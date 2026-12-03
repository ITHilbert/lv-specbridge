<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain\Exceptions;

use ITHilbert\SpecBridge\Domain\ErrorCode;

final class SpecNotFoundException extends SpecBridgeException
{
    public function __construct(private readonly string $path, string $message = '')
    {
        parent::__construct($message !== '' ? $message : "Die Spezifikation „{$path}“ existiert nicht.");
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::SpecNotFound;
    }

    public function details(): array
    {
        return ['path' => $this->path];
    }
}
