<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain\Exceptions;

use Illuminate\Http\JsonResponse;
use ITHilbert\SpecBridge\Domain\ErrorCode;
use RuntimeException;

/**
 * Basis aller SpecBridge-Fehler. Laravel ruft render() automatisch auf und
 * liefert damit das einheitliche Fehlerformat {"error": {code, message, details}}.
 */
abstract class SpecBridgeException extends RuntimeException
{
    abstract public function errorCode(): ErrorCode;

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [];
    }

    /**
     * Fachliche Fehler gehören zum normalen Betrieb und werden nicht geloggt.
     * true = "erledigt", Laravel loggt dann nicht.
     */
    public function report(): bool
    {
        return true;
    }

    public function render(): JsonResponse
    {
        $error = [
            'code' => $this->errorCode()->value,
            'message' => $this->getMessage(),
        ];

        $details = $this->details();
        if ($details !== []) {
            $error['details'] = $details;
        }

        return new JsonResponse(['error' => $error], $this->errorCode()->status(), [
            'Cache-Control' => 'no-store',
        ]);
    }
}
