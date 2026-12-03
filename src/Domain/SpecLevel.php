<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Ebene einer Spec, abgeleitet aus ihrem Pfad (siehe spec-format.md#ablage):
 *   global/…            → Global
 *   <modul>/_*.md       → Modul
 *   alles andere        → Seite
 * Modul ist der erste Ordner (außer "global").
 */
enum SpecLevel: string
{
    case Global = 'global';
    case Modul = 'modul';
    case Seite = 'seite';

    public const GLOBAL_DIRECTORY = 'global';

    public static function of(SpecPath $path): self
    {
        $segments = explode('/', $path->value);

        if (count($segments) > 1 && $segments[0] === self::GLOBAL_DIRECTORY) {
            return self::Global;
        }

        if (count($segments) > 1 && str_starts_with((string) end($segments), '_')) {
            return self::Modul;
        }

        return self::Seite;
    }

    public static function moduleOf(SpecPath $path): ?string
    {
        $segments = explode('/', $path->value);

        if (count($segments) < 2 || $segments[0] === self::GLOBAL_DIRECTORY) {
            return null;
        }

        return $segments[0];
    }
}
