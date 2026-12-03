<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Contracts;

use ITHilbert\SpecBridge\Domain\Exceptions\InvalidSpecPathException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecConflictException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecExistsException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecNotFoundException;
use ITHilbert\SpecBridge\Domain\Exceptions\StorageException;
use ITHilbert\SpecBridge\Domain\SpecDocument;
use ITHilbert\SpecBridge\Domain\SpecPath;

/**
 * Port für den Zugriff auf Spec-Dateien. Implementierungen garantieren, dass
 * ausschließlich Dateien innerhalb des Spec-Verzeichnisses gelesen und
 * geschrieben werden (auch nach Auflösung symbolischer Links).
 */
interface SpecStorage
{
    /**
     * @throws SpecNotFoundException
     * @throws InvalidSpecPathException
     */
    public function read(SpecPath $path): SpecDocument;

    /**
     * @throws InvalidSpecPathException
     */
    public function exists(SpecPath $path): bool;

    /**
     * Überschreibt die Datei nur, wenn ihr aktueller ETag $baseEtag entspricht.
     *
     * @throws SpecNotFoundException
     * @throws SpecConflictException
     * @throws InvalidSpecPathException
     * @throws StorageException
     */
    public function update(SpecPath $path, string $content, string $baseEtag): SpecDocument;

    /**
     * Legt eine neue Datei an; existiert sie bereits, wird nichts verändert.
     *
     * @throws SpecExistsException
     * @throws InvalidSpecPathException
     * @throws StorageException
     */
    public function create(SpecPath $path, string $content): SpecDocument;

    /**
     * Alle gültigen Spec-Dateien, alphabetisch sortiert.
     *
     * @return list<SpecPath>
     */
    public function all(): array;

    /**
     * Absoluter Pfad des Spec-Verzeichnisses (wie konfiguriert).
     */
    public function basePath(): string;
}
