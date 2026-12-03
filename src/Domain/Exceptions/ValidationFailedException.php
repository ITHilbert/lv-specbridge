<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain\Exceptions;

use ITHilbert\SpecBridge\Domain\ErrorCode;

final class ValidationFailedException extends SpecBridgeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(private readonly array $errors)
    {
        parent::__construct('Die Anfrage ist unvollständig oder ungültig.');
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::ValidationFailed;
    }

    public function details(): array
    {
        return ['errors' => $this->errors];
    }
}
