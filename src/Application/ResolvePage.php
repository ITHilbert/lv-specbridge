<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecBridgeException;
use ITHilbert\SpecBridge\Domain\PageContext;
use ITHilbert\SpecBridge\Domain\ResolveReason;
use ITHilbert\SpecBridge\Domain\SpecKind;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Markdown\MarkdownAnalyzer;
use ITHilbert\SpecBridge\SpecBridgeConfig;

/**
 * Antwort von GET /resolve: Route und zugeordnete Feature-Spec, dazu die
 * Domain-Specs, die diese Spec verlinkt (eine Stufe, in Reihenfolge, ohne
 * Doppelte), und alle Global-Specs. Titel werden nur aus der ersten
 * Überschrift gelesen.
 */
final class ResolvePage
{
    public function __construct(
        private readonly ResolveRouteSpec $resolver,
        private readonly SpecStorage $storage,
        private readonly MarkdownAnalyzer $analyzer,
        private readonly SpecBridgeConfig $config,
    ) {}

    public function __invoke(string $url, string $method): PageContext
    {
        $match = ($this->resolver)($url, $method);

        $global = [];
        foreach ($this->storage->all() as $path) {
            if (SpecKind::of($path) === SpecKind::Global) {
                $global[] = ['path' => $path->value, 'title' => $this->titleOf($path)];
            }
        }

        $domains = [];
        if ($match->reason === ResolveReason::Mapped && $match->specPath !== null && $match->specExists) {
            $domains = $this->linkedDomains($match->specPath);
        }

        return new PageContext($match, $domains, $global);
    }

    /**
     * @return list<array{path: string, title: ?string, exists: bool}>
     */
    private function linkedDomains(string $featurePath): array
    {
        try {
            $path = $this->config->specPath($featurePath);
            $rendered = $this->analyzer->analyze($this->storage->read($path)->content);
        } catch (SpecBridgeException) {
            return [];
        }

        $domains = [];
        foreach ($rendered->specLinks($path, $this->config->extensions()) as $link) {
            if (SpecKind::of($link['path']) !== SpecKind::Domain) {
                continue;
            }
            $exists = $this->storage->exists($link['path']);
            $domains[] = [
                'path' => $link['path']->value,
                'title' => $exists ? $this->titleOf($link['path']) : null,
                'exists' => $exists,
            ];
        }

        return $domains;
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
