<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;
use ITHilbert\SpecBridge\Domain\ResolveReason;
use ITHilbert\SpecBridge\Domain\RouteSpecMatch;
use ITHilbert\SpecBridge\SpecBridgeConfig;

/**
 * Seiten-Routen des Projekts für specbridge:routes und die Bestandsaufnahme:
 * benannte GET-Routen ohne API-, Asset- und Package-interne Routen.
 */
final class ListPageRoutes
{
    public function __construct(
        private readonly Router $router,
        private readonly ResolveRouteSpec $resolver,
        private readonly SpecBridgeConfig $config,
    ) {}

    /**
     * @return list<RouteSpecMatch>
     */
    public function __invoke(bool $onlyMissing = false): array
    {
        $exclude = [...$this->config->pageRouteExclude(), $this->config->prefix(), $this->config->prefix().'/*'];
        $pages = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            if (! $this->isPage($route, $exclude)) {
                continue;
            }

            $match = $this->resolver->describe($route);
            if ($onlyMissing && $match->reason === ResolveReason::Mapped && $match->specExists) {
                continue;
            }

            $pages[] = $match;
        }

        usort($pages, static fn (RouteSpecMatch $a, RouteSpecMatch $b): int => strcmp((string) $a->routeName, (string) $b->routeName));

        return $pages;
    }

    /**
     * @param  list<string>  $exclude
     */
    private function isPage(Route $route, array $exclude): bool
    {
        if ($route->getName() === null || ! in_array('GET', $route->methods(), true)) {
            return false;
        }

        if (in_array('api', $route->gatherMiddleware(), true)) {
            return false;
        }

        return ! Str::is($exclude, ltrim($route->uri(), '/'));
    }
}
