<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Art einer Spec, abgeleitet aus dem ersten Ordner (spec-format.md#ablage):
 *   global/…    → Global  (Konventionen ohne eigene Logik)
 *   domain/…    → Domain  (Geschäftsobjekte)
 *   features/…  → Feature (fachliche Funktion)
 * Alles andere gilt als Feature, liegt aber außerhalb der Struktur (isOutside).
 */
enum SpecKind: string
{
    case Global = 'global';
    case Domain = 'domain';
    case Feature = 'feature';

    public static function of(SpecPath $path): self
    {
        return match (self::topDirectory($path)) {
            'global' => self::Global,
            'domain' => self::Domain,
            default => self::Feature,
        };
    }

    public static function isOutside(SpecPath $path): bool
    {
        return ! in_array(self::topDirectory($path), ['global', 'domain', 'features'], true);
    }

    public function directory(): string
    {
        return match ($this) {
            self::Global => 'global',
            self::Domain => 'domain',
            self::Feature => 'features',
        };
    }

    private static function topDirectory(SpecPath $path): ?string
    {
        $segments = explode('/', $path->value);

        return count($segments) > 1 ? $segments[0] : null;
    }
}
