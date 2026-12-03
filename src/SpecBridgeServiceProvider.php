<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge;

use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use ITHilbert\SpecBridge\Console\CheckSpecsCommand;
use ITHilbert\SpecBridge\Console\InstallCommand;
use ITHilbert\SpecBridge\Console\RoutesCommand;
use ITHilbert\SpecBridge\Console\SyncCommand;
use ITHilbert\SpecBridge\Contracts\RouteMap;
use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Http\Middleware\EnsureSpecBridgeIsActive;
use ITHilbert\SpecBridge\Http\Middleware\GuardExtensionRequest;
use ITHilbert\SpecBridge\Infrastructure\FilesystemSpecStorage;
use ITHilbert\SpecBridge\Infrastructure\RouteMapFile;
use ITHilbert\SpecBridge\Infrastructure\WorkingCopy;
use ITHilbert\SpecBridge\Markdown\MarkdownAnalyzer;
use ITHilbert\SpecBridge\Routing\RouteSpecMacro;
use ITHilbert\SpecBridge\View\SpecActionAttribute;

final class SpecBridgeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/specbridge.php', 'specbridge');

        $this->app->singleton(SpecBridgeConfig::class);
        $this->app->singleton(MarkdownAnalyzer::class);
        $this->app->scoped(WorkingCopy::class, static function ($app): WorkingCopy {
            $config = $app->make(SpecBridgeConfig::class);

            return new WorkingCopy($config->sourcePath(), $config->workingCopyRoot());
        });

        // Bei Arbeitskopie wird vor jedem Zugriff geprüft, ob ein Deploy neue Specs gebracht hat.
        $this->app->bind(SpecStorage::class, static function ($app): SpecStorage {
            $config = $app->make(SpecBridgeConfig::class);
            if ($config->usesWorkingCopy()) {
                $app->make(WorkingCopy::class)->ensureFresh();
            }

            return new FilesystemSpecStorage($config->specsPath(), $config->extensions());
        });

        $this->app->bind(RouteMap::class, static function ($app): RouteMap {
            $config = $app->make(SpecBridgeConfig::class);
            if ($config->usesWorkingCopy()) {
                $app->make(WorkingCopy::class)->ensureFresh();
            }

            return new RouteMapFile($config->specsPath());
        });
    }

    public function boot(): void
    {
        // Immer registrieren – auch in Produktion –, damit ->spec() in routes/web.php nie fehlt.
        RouteSpecMacro::register();
        $this->registerBladeDirective();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/specbridge.php' => $this->app->configPath('specbridge.php'),
            ], 'specbridge-config');

            $this->commands([CheckSpecsCommand::class, InstallCommand::class, RoutesCommand::class, SyncCommand::class]);
        }

        $config = $this->app->make(SpecBridgeConfig::class);
        if (! $config->isActive()) {
            return;
        }

        $this->keepRequestBodiesUntouched($config->prefix());
        $this->registerRoutes($config->prefix());
    }

    private function registerRoutes(string $prefix): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::prefix($prefix)
            ->name('specbridge.')
            ->middleware([EnsureSpecBridgeIsActive::class, GuardExtensionRequest::class])
            ->group(__DIR__.'/../routes/api.php');
    }

    /**
     * Markdown muss byte-genau ankommen: keine getrimmten Zeilen, kein null statt "".
     */
    private function keepRequestBodiesUntouched(string $prefix): void
    {
        $skip = static fn (Request $request): bool => $request->is($prefix, $prefix.'/*');

        if (class_exists(TrimStrings::class)) {
            TrimStrings::skipWhen($skip);
        }
        if (class_exists(ConvertEmptyStringsToNull::class)) {
            ConvertEmptyStringsToNull::skipWhen($skip);
        }
    }

    private function registerBladeDirective(): void
    {
        $this->callAfterResolving('blade.compiler', static function (BladeCompiler $blade): void {
            $blade->directive('specAction', static fn (string $expression): string => '<?php echo app(\\'.SpecActionAttribute::class.'::class)->render('.$expression.'); ?>');
        });
    }
}
