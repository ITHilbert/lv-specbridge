<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use ITHilbert\SpecBridge\Domain\Exceptions\NotActiveException;
use ITHilbert\SpecBridge\SpecBridgeConfig;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zweite Sperre zur Laufzeit: Selbst wenn die Routen (z. B. über einen alten
 * route:cache) registriert sind, antwortet die API außerhalb der erlaubten
 * Umgebung oder ohne SPECBRIDGE_ENABLED mit 404.
 */
final class EnsureSpecBridgeIsActive
{
    public function __construct(private readonly SpecBridgeConfig $config) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->config->isActive()) {
            throw new NotActiveException('SpecBridge ist nicht aktiv (SPECBRIDGE_ENABLED und APP_ENV prüfen).');
        }

        return $next($request);
    }
}
