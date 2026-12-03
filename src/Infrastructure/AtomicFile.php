<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Infrastructure;

use ITHilbert\SpecBridge\Domain\Exceptions\StorageException;

/**
 * Schreibt eine Datei atomar: Temp-Datei im selben Verzeichnis, dann rename().
 * Leser sehen immer entweder die alte oder die neue Fassung.
 */
final class AtomicFile
{
    public static function write(string $target, string $content, ?int $permissions = null): void
    {
        $permissions ??= is_file($target) && ($perms = fileperms($target)) !== false
            ? $perms & 0777
            : 0666 & ~umask();

        $temporary = dirname($target).DIRECTORY_SEPARATOR.'.'.basename($target).'.specbridge-'.bin2hex(random_bytes(6)).'.tmp';

        if (file_put_contents($temporary, $content) !== strlen($content)) {
            self::remove($temporary);
            throw new StorageException('Datei konnte nicht geschrieben werden (Temp-Datei): '.basename($target));
        }

        chmod($temporary, $permissions);

        if (! rename($temporary, $target)) {
            self::remove($temporary);
            throw new StorageException('Datei konnte nicht geschrieben werden (rename): '.basename($target));
        }
    }

    private static function remove(string $file): void
    {
        if (is_file($file)) {
            unlink($file);
        }
    }
}
