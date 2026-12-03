<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Routing;

use Illuminate\Routing\Route;

/**
 * Route-Makro ->spec('customers/index.md').
 *
 * Der Pfad wird im Action-Array der Route abgelegt (nicht in defaults()), damit
 * er weder als Routenparameter noch als Controller-Argument auftaucht und
 * route:cache übersteht.
 */
final class RouteSpecMacro
{
    public const ACTION_KEY = 'specbridge_spec';

    public static function register(): void
    {
        if (Route::hasMacro('spec')) {
            return;
        }

        Route::macro('spec', function (string $path): Route {
            /** @var Route $this */
            $action = $this->getAction();
            $action[RouteSpecMacro::ACTION_KEY] = $path;
            $this->setAction($action);

            return $this;
        });
    }

    public static function specOf(Route $route): ?string
    {
        $value = $route->getAction(self::ACTION_KEY);

        return is_string($value) ? $value : null;
    }
}
