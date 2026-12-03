<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\Exceptions\InvalidSpecPathException;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecBridgeException;
use ITHilbert\SpecBridge\Domain\PageContext;
use ITHilbert\SpecBridge\Domain\ResolveReason;
use ITHilbert\SpecBridge\Domain\SpecLevel;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\SpecBridgeConfig;

/**
 * Antwort von GET /resolve: Route und Seiten-Spec plus die Ebenen darüber –
 * Modul-Specs des Moduls der Seite und alle Global-Specs.
 * Titel werden nur aus der ersten Überschrift gelesen (kein Rendern).
 */
final class ResolvePage
{
    public function __construct(
        private readonly ResolveRouteSpec $resolver,
        private readonly SpecStorage $storage,
        private readonly SpecBridgeConfig $config,
    ) {}

    public function __invoke(string $url, string $method): PageContext
    {
        $match = ($this->resolver)($url, $method);

        $all = $this->storage->all();
        $module = null;

        if ($match->reason === ResolveReason::Mapped && $match->specPath !== null) {
            try {
                $module = SpecLevel::moduleOf($this->config->specPath($match->specPath));
            } catch (InvalidSpecPathException) {
                $module = null;
            }
        }

        $global = [];
        $moduleSpecs = [];
        foreach ($all as $path) {
            $level = SpecLevel::of($path);
            if ($level === SpecLevel::Global) {
                $global[] = ['path' => $path->value, 'title' => $this->titleOf($path)];
            } elseif ($level === SpecLevel::Modul && $module !== null && SpecLevel::moduleOf($path) === $module) {
                $moduleSpecs[$path->value] = ['path' => $path->value, 'title' => $this->titleOf($path), 'exists' => true];
            }
        }

        if ($module !== null) {
            foreach (['_daten.md', '_modul.md'] as $required) {
                $key = $module.'/'.$required;
                $moduleSpecs[$key] ??= ['path' => $key, 'title' => null, 'exists' => false];
            }
            uksort($moduleSpecs, static function (string $a, string $b) use ($module): int {
                $rank = static fn (string $p): int => match ($p) {
                    $module.'/_modul.md' => 0,
                    $module.'/_daten.md' => 1,
                    default => 2,
                };

                return [$rank($a), $a] <=> [$rank($b), $b];
            });
        }

        return new PageContext(
            $match,
            $module === null ? null : ['name' => $module, 'specs' => array_values($moduleSpecs)],
            $global,
        );
    }

    private function titleOf(SpecPath $path): ?string
    {
        try {
            $content = $this->storage->read($path)->content;
        } catch (SpecBridgeException) {
            return null;
        }

        return preg_match('/^#\s+(.+?)\s*#*\s*$/m', $content, $m) === 1 ? $m[1] : null;
    }
}
