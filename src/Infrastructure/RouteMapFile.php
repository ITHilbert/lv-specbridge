<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Infrastructure;

use ITHilbert\SpecBridge\Contracts\RouteMap;
use ITHilbert\SpecBridge\Domain\Exceptions\StorageException;
use JsonException;

/**
 * routes.json im Spec-Verzeichnis. Schreiben atomar unter der gemeinsamen Sperre;
 * eine kaputte Datei wird nie überschrieben.
 */
final class RouteMapFile implements RouteMap
{
    public const FILENAME = 'routes.json';

    public function __construct(
        private readonly string $directory,
        private readonly ?string $lockDirectory = null,
    ) {}

    public function all(): array
    {
        [$entries] = $this->read();

        return $entries;
    }

    public function problem(): ?string
    {
        [, $problem] = $this->read();

        return $problem;
    }

    public function add(string $routeName, string $specPath): bool
    {
        return FileLock::forDirectory($this->directory, $this->lockDirectory)->run(function () use ($routeName, $specPath): bool {
            [$entries, $problem] = $this->read();
            if ($problem !== null) {
                throw new StorageException("routes.json wird nicht geändert: {$problem}");
            }
            if (array_key_exists($routeName, $entries)) {
                return false;
            }

            if (! is_dir($this->directory) && ! mkdir($this->directory, 0775, true) && ! is_dir($this->directory)) {
                throw new StorageException('Das Spec-Verzeichnis konnte nicht angelegt werden.');
            }

            $entries[$routeName] = $specPath;
            ksort($entries);

            AtomicFile::write(
                $this->file(),
                json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n",
            );

            return true;
        });
    }

    private function file(): string
    {
        return $this->directory.DIRECTORY_SEPARATOR.self::FILENAME;
    }

    /**
     * @return array{0: array<string, string>, 1: ?string}
     */
    private function read(): array
    {
        $file = $this->file();
        if (! is_file($file)) {
            return [[], null];
        }

        $raw = file_get_contents($file);
        if ($raw === false) {
            return [[], 'routes.json ist nicht lesbar.'];
        }
        if (trim($raw) === '') {
            return [[], null];
        }

        try {
            $data = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return [[], 'routes.json ist kein gültiges JSON: '.$e->getMessage()];
        }

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            return [[], 'routes.json muss ein Objekt { "routenname": "pfad.md" } sein.'];
        }

        $entries = [];
        foreach ($data as $name => $path) {
            if (is_string($name) && is_string($path)) {
                $entries[$name] = $path;
            }
        }

        return [$entries, null];
    }
}
