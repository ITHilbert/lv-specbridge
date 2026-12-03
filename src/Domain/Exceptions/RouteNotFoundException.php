<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain\Exceptions;

use ITHilbert\SpecBridge\Domain\ErrorCode;

final class RouteNotFoundException extends SpecBridgeException
{
    public function __construct(private readonly string $url, private readonly string $method)
    {
        parent::__construct("Zur URL „{$url}“ ({$method}) gibt es keine Laravel-Route.");
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::RouteNotFound;
    }

    public function details(): array
    {
        return ['url' => $this->url, 'method' => $this->method];
    }
}
