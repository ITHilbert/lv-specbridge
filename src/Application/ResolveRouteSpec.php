<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use ITHilbert\SpecBridge\Contracts\RouteMap;
use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\Exceptions\InvalidSpecPathException;
use ITHilbert\SpecBridge\Domain\Exceptions\RouteNotFoundException;
use ITHilbert\SpecBridge\Domain\MappingSource;
use ITHilbert\SpecBridge\Domain\ResolveReason;
use ITHilbert\SpecBridge\Domain\RouteSpecMatch;
use ITHilbert\SpecBridge\Routing\RouteSpecMacro;
use ITHilbert\SpecBridge\SpecBridgeConfig;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Ermittelt zu einer Seiten-URL die Laravel-Route und deren Spec.
 *
 * Nutzt nur das Routen-Matching des Routers (Pfad, Methode, Domain, where()).
 * Middleware, Controller und Model-Binding laufen dabei NICHT – es werden
 * also keine Datenbankabfragen und keine Seiteneffekte ausgelöst.
 */
final class ResolveRouteSpec
{
    public function __construct(
        private readonly Router $router,
        private readonly SpecStorage $storage,
        private readonly RouteMap $routeMap,
        private readonly SpecBridgeConfig $config,
    ) {}

    public function __invoke(string $url, string $method = 'GET'): RouteSpecMatch
    {
        return $this->describe($this->match($url, strtoupper($method)));
    }

    public function describe(Route $route): RouteSpecMatch
    {
        [$specPath, $source] = $this->mappingOf($route);

        $base = [
            'routeName' => $route->getName(),
            'uri' => '/'.ltrim($route->uri(), '/'),
            'methods' => array_values(array_diff($route->methods(), ['HEAD'])),
            'isFallback' => (bool) $route->isFallback,
            'controller' => self::controllerOf($route),
        ];

        if ($specPath === null) {
            return new RouteSpecMatch(...$base, reason: ResolveReason::NoMapping,
                message: 'Dieser Route ist keine Spezifikation zugeordnet.');
        }

        try {
            $path = $this->config->specPath($specPath);
            $exists = $this->storage->exists($path);
        } catch (InvalidSpecPathException $e) {
            return new RouteSpecMatch(...$base, reason: ResolveReason::InvalidMapping, specPath: $specPath,
                source: $source, message: $e->getMessage());
        }

        return new RouteSpecMatch(...$base, reason: ResolveReason::Mapped, specPath: $path->value,
            source: $source, specExists: $exists,
            message: $exists ? null : "Die zugeordnete Datei „{$path->value}“ existiert noch nicht.");
    }

    /**
     * Makro hat Vorrang vor routes.json.
     *
     * @return array{0: ?string, 1: ?MappingSource}
     */
    public function mappingOf(Route $route): array
    {
        $fromRoute = RouteSpecMacro::specOf($route);
        if ($fromRoute !== null) {
            return [$fromRoute, MappingSource::Route];
        }

        $name = $route->getName();
        $map = $this->routeMap->all();
        if ($name !== null && isset($map[$name])) {
            return [$map[$name], MappingSource::File];
        }

        return [null, null];
    }

    public function routeByName(string $name): ?Route
    {
        return $this->router->getRoutes()->getByName($name);
    }

    /**
     * Lesbare Angabe des Controllers, z. B. "CustomerController@edit",
     * "view: kunden.index" oder "Closure".
     */
    public static function controllerOf(Route $route): string
    {
        $view = $route->defaults['view'] ?? null;
        if (is_string($view)) {
            return 'view: '.$view;
        }

        $action = $route->getActionName();
        if ($action === 'Closure') {
            return 'Closure';
        }

        [$class, $method] = array_pad(explode('@', $action, 2), 2, null);

        return class_basename($class).($method !== null && $method !== '__invoke' ? '@'.$method : '');
    }

    private function match(string $url, string $method): Route
    {
        $request = Request::create($url, $method);

        try {
            return $this->router->getRoutes()->match($request);
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            throw new RouteNotFoundException($url, $method);
        }
    }
}
