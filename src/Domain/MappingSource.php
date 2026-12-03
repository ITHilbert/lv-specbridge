<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Woher die Zuordnung Route → Spec stammt.
 */
enum MappingSource: string
{
    /** Makro ->spec() an der Route */
    case Route = 'route';
    /** Zuordnungsdatei routes.json im Spec-Verzeichnis */
    case File = 'file';
}
