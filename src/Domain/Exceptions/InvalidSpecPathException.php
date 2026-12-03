<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain\Exceptions;

use ITHilbert\SpecBridge\Domain\ErrorCode;

final class InvalidSpecPathException extends SpecBridgeException
{
    public function errorCode(): ErrorCode
    {
        return ErrorCode::InvalidPath;
    }
}
