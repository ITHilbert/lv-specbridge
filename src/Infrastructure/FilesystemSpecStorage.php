<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Infrastructure;

use FilesystemIterator;
use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\Exceptions\InvalidSpecPathException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecConflictException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecExistsException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecNotFoundException;
use ITHilbert\SpecBridge\Domain\Exceptions\StorageException;
use ITHilbert\SpecBridge\Domain\SpecDocument;
use ITHilbert\SpecBridge\Domain\SpecPath;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Spec-Dateien im lokalen Dateisystem.
 *
 * Sicherheit: Jeder Zugriff wird per realpath() gegen das Spec-Verzeichnis
 * geprüft; der aufgelöste Pfad muss wieder ein gültiger SpecPath sein. Damit
 * scheitern "../", absolute Pfade und Symlinks, die aus dem Verzeichnis führen
 * oder auf versteckte/nicht-Markdown-Dateien zeigen.
 *
 * Schreiben: unter einem exklusiven Lock (pro Spec-Verzeichnis), ETag-Vergleich
 * innerhalb des Locks, dann atomar per Temp-Datei + rename().
 */
final class FilesystemSpecStorage implements SpecStorage
{
    /**
     * @param  list<string>  $extensions
     */
    public function __construct(
        private readonly string $basePath,
        private readonly array $extensions = ['md'],
        private readonly ?string $lockDirectory = null,
    ) {}

    private function lock(): FileLock
    {
        return FileLock::forDirectory($this->basePath, $this->lockDirectory);
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function read(SpecPath $path): SpecDocument
    {
        $file = $this->existingFile($path);

        return $this->load($path, $file);
    }

    public function exists(SpecPath $path): bool
    {
        try {
            $this->existingFile($path);
        } catch (SpecNotFoundException) {
            return false;
        }

        return true;
    }

    public function update(SpecPath $path, string $content, string $baseEtag): SpecDocument
    {
        return $this->lock()->run(function () use ($path, $content, $baseEtag): SpecDocument {
            $file = $this->existingFile($path);
            $current = $this->load($path, $file);

            if (! hash_equals($current->etag, $baseEtag)) {
                throw new SpecConflictException($current);
            }

            if ($current->content === $content) {
                return $current;
            }

            AtomicFile::write($file, $content);
            clearstatcache(true, $file);

            return $this->load($path, $file);
        });
    }

    public function create(SpecPath $path, string $content): SpecDocument
    {
        return $this->lock()->run(function () use ($path, $content): SpecDocument {
            $base = $this->ensureBaseDirectory();
            $target = $base.DIRECTORY_SEPARATOR.$path->value;

            if (file_exists($target) || is_link($target)) {
                throw new SpecExistsException("Die Spezifikation „{$path->value}“ existiert bereits.");
            }

            $directory = $this->ensureDirectoryInside(dirname($target), $base, $path);
            $target = $directory.DIRECTORY_SEPARATOR.basename($target);

            AtomicFile::write($target, $content);
            clearstatcache(true, $target);

            return $this->load($path, $target);
        });
    }

    public function all(): array
    {
        $base = $this->realBase();
        if ($base === null) {
            return [];
        }

        $paths = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($base) + 1));
            if (! SpecPath::isValid($relative, $this->extensions)) {
                continue;
            }

            $path = SpecPath::fromString($relative, $this->extensions);
            try {
                $this->existingFile($path);
            } catch (SpecNotFoundException|InvalidSpecPathException) {
                // z. B. Symlink nach außen: nicht auflisten
                continue;
            }
            $paths[] = $path;
        }

        usort($paths, static fn (SpecPath $a, SpecPath $b): int => strcmp($a->value, $b->value));

        return $paths;
    }

    /**
     * @throws SpecNotFoundException
     * @throws InvalidSpecPathException
     */
    private function existingFile(SpecPath $path): string
    {
        $base = $this->realBase();
        if ($base === null) {
            throw new SpecNotFoundException($path->value, "Das Spec-Verzeichnis „{$this->basePath}“ existiert nicht.");
        }

        $candidate = $base.DIRECTORY_SEPARATOR.$path->value;
        if (! file_exists($candidate)) {
            throw new SpecNotFoundException($path->value);
        }

        $real = realpath($candidate);
        if ($real === false) {
            throw new SpecNotFoundException($path->value);
        }

        $this->assertResolvedInside($real, $base, $path);

        if (! is_file($real)) {
            throw new SpecNotFoundException($path->value, "„{$path->value}“ ist keine Datei.");
        }

        return $real;
    }

    /**
     * @throws InvalidSpecPathException
     */
    private function assertResolvedInside(string $real, string $base, SpecPath $path): void
    {
        if (! str_starts_with($real, $base.DIRECTORY_SEPARATOR)) {
            throw new InvalidSpecPathException("„{$path->value}“ verweist (z. B. per Symlink) auf eine Datei außerhalb des Spec-Verzeichnisses.");
        }

        $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($base) + 1));
        if (! SpecPath::isValid($relative, $this->extensions)) {
            throw new InvalidSpecPathException("„{$path->value}“ verweist auf eine nicht zulässige Datei.");
        }
    }

    private function realBase(): ?string
    {
        $real = realpath($this->basePath);

        return ($real !== false && is_dir($real)) ? $real : null;
    }

    private function ensureBaseDirectory(): string
    {
        $base = $this->realBase();
        if ($base !== null) {
            return $base;
        }

        if (! mkdir($this->basePath, 0775, true) && ! is_dir($this->basePath)) {
            throw new StorageException("Das Spec-Verzeichnis „{$this->basePath}“ konnte nicht angelegt werden.");
        }

        return $this->realBase() ?? throw new StorageException("Das Spec-Verzeichnis „{$this->basePath}“ ist nicht lesbar.");
    }

    /**
     * Legt fehlende Unterverzeichnisse an – aber nur, wenn das nächste
     * existierende Elternverzeichnis (aufgelöst) im Spec-Verzeichnis liegt.
     */
    private function ensureDirectoryInside(string $directory, string $base, SpecPath $path): string
    {
        $existing = $directory;
        while (! file_exists($existing) && $existing !== dirname($existing)) {
            $existing = dirname($existing);
        }

        $realExisting = realpath($existing);
        if ($realExisting === false || ($realExisting !== $base && ! str_starts_with($realExisting, $base.DIRECTORY_SEPARATOR))) {
            throw new InvalidSpecPathException("„{$path->value}“ liegt außerhalb des Spec-Verzeichnisses.");
        }

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new StorageException("Das Verzeichnis für „{$path->value}“ konnte nicht angelegt werden.");
        }

        $realDirectory = realpath($directory);
        if ($realDirectory === false || ($realDirectory !== $base && ! str_starts_with($realDirectory, $base.DIRECTORY_SEPARATOR))) {
            throw new InvalidSpecPathException("„{$path->value}“ liegt außerhalb des Spec-Verzeichnisses.");
        }

        return $realDirectory;
    }

    private function load(SpecPath $path, string $file): SpecDocument
    {
        $content = file_get_contents($file);
        if ($content === false) {
            throw new StorageException("Die Spezifikation „{$path->value}“ konnte nicht gelesen werden.");
        }

        $modified = filemtime($file);

        return new SpecDocument($path, $content, SpecDocument::etagFor($content), $modified === false ? null : $modified);
    }
}
