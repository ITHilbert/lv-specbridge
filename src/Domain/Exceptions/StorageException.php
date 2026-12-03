<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain\Exceptions;

use ITHilbert\SpecBridge\Domain\ErrorCode;

/**
 * Technischer Fehler beim Dateizugriff (Rechte, volles Dateisystem, Lock).
 * Wird im Gegensatz zu fachlichen Fehlern geloggt.
 */
final class StorageException extends SpecBridgeException
{
    public function errorCode(): ErrorCode
    {
        return ErrorCode::StorageError;
    }

    public function report(): bool
    {
        return false;
    }
}
