<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

use ITHilbert\SpecBridge\Domain\Exceptions\InvalidSpecPathException;

/**
 * Relativer, syntaktisch sicherer Pfad einer Spezifikation innerhalb des
 * Spec-Verzeichnisses, z. B. "customers/index.md".
 *
 * Prüft nur die Form. Ob der Pfad nach Auflösung von Symlinks im Verzeichnis
 * liegt, prüft zusätzlich der Storage (realpath).
 */
final readonly class SpecPath
{
    public const MAX_LENGTH = 255;

    private const SEGMENT_PATTERN = '/^[\p{L}\p{N} _.\-]+$/u';

    private function __construct(public string $value) {}

    /**
     * @param  list<string>  $extensions  erlaubte Dateiendungen ohne Punkt, klein geschrieben
     *
     * @throws InvalidSpecPathException
     */
    public static function fromString(string $path, array $extensions = ['md']): self
    {
        $reason = self::violation($path, $extensions);
        if ($reason !== null) {
            throw new InvalidSpecPathException("Ungültiger Spec-Pfad „{$path}“: {$reason}");
        }

        return new self($path);
    }

    /**
     * @param  list<string>  $extensions
     */
    public static function isValid(string $path, array $extensions = ['md']): bool
    {
        return self::violation($path, $extensions) === null;
    }

    public function basename(): string
    {
        return basename($this->value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * @param  list<string>  $extensions
     */
    private static function violation(string $path, array $extensions): ?string
    {
        if ($path === '') {
            return 'Pfad ist leer.';
        }
        if (strlen($path) > self::MAX_LENGTH) {
            return 'Pfad ist länger als '.self::MAX_LENGTH.' Zeichen.';
        }
        if (! mb_check_encoding($path, 'UTF-8')) {
            return 'Pfad ist kein gültiges UTF-8.';
        }
        if (str_contains($path, "\0") || str_contains($path, '\\')) {
            return 'Nullbytes und Backslashes sind nicht erlaubt.';
        }
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path) === 1) {
            return 'Nur relative Pfade sind erlaubt.';
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return 'Leere Segmente sowie „.“ und „..“ sind nicht erlaubt.';
            }
            if (str_starts_with($segment, '.')) {
                return 'Versteckte Dateien und Verzeichnisse sind nicht erlaubt.';
            }
            if ($segment !== trim($segment)) {
                return 'Segmente dürfen nicht mit Leerzeichen beginnen oder enden.';
            }
            if (preg_match(self::SEGMENT_PATTERN, $segment) !== 1) {
                return 'Erlaubt sind Buchstaben, Ziffern, Leerzeichen sowie „_“, „-“ und „.“.';
            }
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($extension, $extensions, true)) {
            return 'Erlaubt sind nur Dateien mit der Endung '.implode(', ', array_map(static fn (string $e): string => '.'.$e, $extensions)).'.';
        }

        return null;
    }
}
