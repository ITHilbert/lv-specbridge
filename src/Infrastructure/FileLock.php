<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Infrastructure;

use ITHilbert\SpecBridge\Domain\Exceptions\StorageException;

/**
 * Exklusive Sperre pro Spec-Verzeichnis (flock auf eine Datei im Temp- oder
 * Lock-Verzeichnis). Alle Schreibvorgänge – Specs, routes.json, Zurücksetzen
 * der Arbeitskopie – laufen unter derselben Sperre.
 */
final class FileLock
{
    private function __construct(private readonly string $lockFile) {}

    public static function forDirectory(string $directory, ?string $lockDirectory = null): self
    {
        $lockDirectory ??= sys_get_temp_dir();

        return new self($lockDirectory.DIRECTORY_SEPARATOR.'specbridge-'.md5($directory).'.lock');
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(callable $callback): mixed
    {
        $handle = fopen($this->lockFile, 'c');
        if ($handle === false) {
            throw new StorageException("Lock-Datei „{$this->lockFile}“ konnte nicht geöffnet werden.");
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new StorageException('Die Spec-Dateien konnten nicht gesperrt werden.');
            }

            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
