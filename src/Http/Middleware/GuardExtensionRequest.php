<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use ITHilbert\SpecBridge\Domain\Exceptions\MissingHeaderException;
use ITHilbert\SpecBridge\Domain\Exceptions\OriginForbiddenException;
use ITHilbert\SpecBridge\Domain\Exceptions\UnauthorizedException;
use ITHilbert\SpecBridge\SpecBridgeConfig;
use Symfony\Component\HttpFoundation\Response;

/**
 * Schutz vor Zugriffen aus fremden Webseiten (Cross-Origin):
 *
 * 1. Pflicht-Header X-SpecBridge: 1 – ein Browser darf ihn von einer fremden
 *    Seite nur nach CORS-Preflight senden; den beantwortet SpecBridge nie.
 * 2. Ist ein Origin-Header gesetzt, muss er zu allowed_origins passen
 *    (Standard: nur chrome-extension://*).
 * 3. Optional: Bearer-Token, falls specbridge.token gesetzt ist.
 *
 * Antworten werden nie gecacht und tragen keine CORS-Freigaben.
 */
final class GuardExtensionRequest
{
    public const HEADER = 'X-SpecBridge';

    public function __construct(private readonly SpecBridgeConfig $config) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->headers->get(self::HEADER) !== '1') {
            throw new MissingHeaderException('Der Header „X-SpecBridge: 1“ fehlt.');
        }

        $origin = $request->headers->get('Origin');
        if ($origin !== null && ! Str::is($this->config->allowedOrigins(), $origin)) {
            throw new OriginForbiddenException("Zugriff von „{$origin}“ ist nicht erlaubt.");
        }

        $token = $this->config->token();
        if ($token !== null && ! hash_equals($token, (string) $request->bearerToken())) {
            throw new UnauthorizedException('Fehlender oder falscher SpecBridge-Token.');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
