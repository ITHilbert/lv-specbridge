<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain\Exceptions;

use ITHilbert\SpecBridge\Domain\ErrorCode;

final class ActionNotFoundException extends SpecBridgeException
{
    public function __construct(private readonly string $actionId)
    {
        parent::__construct("Die Aktion „{$actionId}“ ist in keiner Spezifikation mit <!-- spec-action: {$actionId} --> dokumentiert.");
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::ActionNotFound;
    }

    public function details(): array
    {
        return ['id' => $this->actionId];
    }
}
