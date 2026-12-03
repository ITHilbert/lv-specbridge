<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Contracts;

use ITHilbert\SpecBridge\Domain\Exceptions\StorageException;

/**
 * Zuordnungsdatei routes.json (Routenname → Spec-Pfad) für Routen ohne Makro.
 */
interface RouteMap
{
    /**
     * Gültige Einträge; bei unlesbarer Datei leer (problem() nennt den Grund).
     *
     * @return array<string, string>
     */
    public function all(): array;

    /**
     * Beschreibung, falls die Datei existiert, aber kein gültiges JSON-Objekt ist.
     */
    public function problem(): ?string;

    /**
     * Fügt einen Eintrag hinzu. Bestehende Einträge werden nie überschrieben.
     *
     * @return bool true, wenn der Eintrag neu geschrieben wurde
     *
     * @throws StorageException
     */
    public function add(string $routeName, string $specPath): bool;
}
