<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Infrastructure;

use FilesystemIterator;
use ITHilbert\SpecBridge\Domain\Exceptions\StorageException;
use ITHilbert\SpecBridge\Domain\WorkingCopyStatus;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Arbeitskopie der Specs für Instanzen aus einem Image.
 *
 * Quelle sind die Specs im Image (.project/specs). Die Kopie liegt unter
 * <root>/specs, der Zustand (Fingerabdruck der Quelle, Zeitpunkt) unter
 * <root>/state.json. Ändert sich der Fingerabdruck der Quelle – also nach
 * einem Deploy –, wird die Kopie vollständig durch die Quelle ersetzt.
 */
final class WorkingCopy
{
    private bool $checked = false;

    public function __construct(
        private readonly string $sourcePath,
        private readonly string $root,
        private readonly ?string $lockDirectory = null,
    ) {}

    public function specsPath(): string
    {
        return $this->root.DIRECTORY_SEPARATOR.'specs';
    }

    /**
     * Legt die Kopie an bzw. setzt sie zurück, wenn sich die Quelle geändert hat.
     * Pro Instanz (Request) nur einmal geprüft.
     *
     * @return bool true, wenn die Kopie (neu) aus der Quelle erzeugt wurde
     */
    public function ensureFresh(): bool
    {
        if ($this->checked) {
            return false;
        }
        $this->checked = true;

        return $this->lock()->run(function (): bool {
            $fingerprint = $this->fingerprint($this->sourcePath);
            $state = $this->state();

            if ($state !== null && $state['fingerprint'] === $fingerprint && is_dir($this->specsPath())) {
                return false;
            }

            $this->replaceFromSource($fingerprint);

            return true;
        });
    }

    /**
     * Setzt die Kopie ausdrücklich auf den Stand der Quelle zurück.
     */
    public function reset(): void
    {
        $this->lock()->run(function (): void {
            $this->replaceFromSource($this->fingerprint($this->sourcePath));
        });
        $this->checked = true;
    }

    public function status(): WorkingCopyStatus
    {
        $state = $this->state();
        $source = $this->hashes($this->sourcePath);
        $copy = is_dir($this->specsPath()) ? $this->hashes($this->specsPath()) : [];

        $changed = [];
        foreach (array_unique([...array_keys($source), ...array_keys($copy)]) as $path) {
            if (($source[$path] ?? null) !== ($copy[$path] ?? null)) {
                $changed[] = $path;
            }
        }
        sort($changed);

        return new WorkingCopyStatus(
            exists: is_dir($this->specsPath()),
            syncedAt: $state['synced_at'] ?? null,
            sourceChanged: $state === null || $state['fingerprint'] !== $this->fingerprint($this->sourcePath),
            changedPaths: $changed,
        );
    }

    private function lock(): FileLock
    {
        return FileLock::forDirectory($this->specsPath(), $this->lockDirectory);
    }

    private function replaceFromSource(string $fingerprint): void
    {
        if (! is_dir($this->root) && ! mkdir($this->root, 0775, true) && ! is_dir($this->root)) {
            throw new StorageException("Verzeichnis „{$this->root}“ für die Arbeitskopie konnte nicht angelegt werden.");
        }

        $fresh = $this->root.DIRECTORY_SEPARATOR.'specs.new-'.bin2hex(random_bytes(4));
        mkdir($fresh, 0775, true);

        foreach ($this->files($this->sourcePath) as $relative => $absolute) {
            $target = $fresh.DIRECTORY_SEPARATOR.$relative;
            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), 0775, true);
            }
            if (! copy($absolute, $target)) {
                $this->removeDirectory($fresh);
                throw new StorageException("„{$relative}“ konnte nicht in die Arbeitskopie kopiert werden.");
            }
        }

        $old = $this->root.DIRECTORY_SEPARATOR.'specs.old-'.bin2hex(random_bytes(4));
        if (is_dir($this->specsPath()) && ! rename($this->specsPath(), $old)) {
            $this->removeDirectory($fresh);
            throw new StorageException('Die alte Arbeitskopie konnte nicht ersetzt werden.');
        }
        if (! rename($fresh, $this->specsPath())) {
            throw new StorageException('Die neue Arbeitskopie konnte nicht aktiviert werden.');
        }
        if (is_dir($old)) {
            $this->removeDirectory($old);
        }

        AtomicFile::write(
            $this->root.DIRECTORY_SEPARATOR.'state.json',
            json_encode(['fingerprint' => $fingerprint, 'synced_at' => date(DATE_ATOM)], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n",
        );
    }

    /**
     * @return array{fingerprint: string, synced_at: string}|null
     */
    private function state(): ?array
    {
        $file = $this->root.DIRECTORY_SEPARATOR.'state.json';
        if (! is_file($file)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($file), true);
        if (! is_array($data) || ! is_string($data['fingerprint'] ?? null) || ! is_string($data['synced_at'] ?? null)) {
            return null;
        }

        return ['fingerprint' => $data['fingerprint'], 'synced_at' => $data['synced_at']];
    }

    private function fingerprint(string $directory): string
    {
        $lines = [];
        foreach ($this->hashes($directory) as $relative => $hash) {
            $lines[] = $relative.':'.$hash;
        }

        return hash('sha256', implode("\n", $lines));
    }

    /**
     * @return array<string, string> relativer Pfad => sha1, sortiert
     */
    private function hashes(string $directory): array
    {
        $hashes = [];
        foreach ($this->files($directory) as $relative => $absolute) {
            $hashes[$relative] = (string) sha1_file($absolute);
        }
        ksort($hashes);

        return $hashes;
    }

    /**
     * Reguläre Dateien ohne versteckte Segmente (keine Temp-Dateien, kein .git).
     *
     * @return array<string, string> relativer Pfad => absoluter Pfad
     */
    private function files(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $base = rtrim((string) realpath($directory), DIRECTORY_SEPARATOR);
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($base) + 1));
            foreach (explode('/', $relative) as $segment) {
                if (str_starts_with($segment, '.')) {
                    continue 2;
                }
            }
            $files[$relative] = $file->getPathname();
        }

        return $files;
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory) || is_link($directory)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        /** @var SplFileInfo $entry */
        foreach ($iterator as $entry) {
            if ($entry->isDir() && ! $entry->isLink()) {
                rmdir($entry->getPathname());
            } else {
                unlink($entry->getPathname());
            }
        }
        rmdir($directory);
    }
}
