<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Domain\SpecAction;
use ITHilbert\SpecBridge\Domain\SpecLevel;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Domain\TemplateAction;
use ITHilbert\SpecBridge\Domain\TemplateResult;
use ITHilbert\SpecBridge\SpecBridgeConfig;

/**
 * Erzeugt den Vorlagentext einer neuen Spec passend zu ihrer Ebene, ohne eine
 * Datei anzulegen (POST /template; Grundlage für POST /spec ohne Inhalt).
 */
final class BuildTemplate
{
    public function __construct(
        private readonly SpecTemplates $templates,
        private readonly ResolveRouteSpec $resolver,
        private readonly ListSpecs $listSpecs,
        private readonly FindAction $findAction,
        private readonly SpecBridgeConfig $config,
    ) {}

    /**
     * @param  list<TemplateAction>  $actions
     */
    public function __invoke(?string $path, ?string $title, ?string $routeName, array $actions): TemplateResult
    {
        $route = $routeName !== null ? $this->resolver->routeByName($routeName) : null;
        $match = $route !== null ? $this->resolver->describe($route) : null;

        if ($path === null || $path === '') {
            $mapped = $match?->specPath;
            $controllerClass = $route !== null ? explode('@', $route->getActionName())[0] : null;
            $path = $mapped ?? $this->templates->suggestPath($routeName, $controllerClass);
        }
        $specPath = $this->config->specPath($path);

        [$actions, $skipped] = $this->withoutDocumented($actions, $specPath);
        $title = $title !== null && trim($title) !== '' ? $title : null;

        $content = match (SpecLevel::of($specPath)) {
            SpecLevel::Seite => $this->templates->page($title ?? $routeName ?? $this->templates->titleForPath($specPath), $match, $actions),
            SpecLevel::Modul => $this->moduleLevel($specPath, $title),
            SpecLevel::Global => $this->templates->generic($title ?? $this->templates->titleForPath($specPath)),
        };

        return new TemplateResult($content, $specPath->value, $skipped);
    }

    private function moduleLevel(SpecPath $path, ?string $title): string
    {
        $name = basename($path->value);
        $title ??= $this->templates->titleForPath($path);

        if ($name === '_modul.md') {
            $module = SpecLevel::moduleOf($path);
            $pages = [];
            foreach (($this->listSpecs)() as $entry) {
                if (SpecLevel::moduleOf($entry['path']) === $module && SpecLevel::of($entry['path']) === SpecLevel::Seite) {
                    $pages[] = ['path' => $entry['path']->value, 'title' => $entry['title']];
                }
            }

            return $this->templates->module($title, $pages);
        }

        if ($name === '_daten.md') {
            return $this->templates->data($title);
        }

        return $this->templates->generic($title);
    }

    /**
     * Aktionen, die schon in einer anderen Spec dokumentiert sind, werden nicht erneut angelegt.
     *
     * @param  list<TemplateAction>  $actions
     * @return array{0: list<TemplateAction>, 1: list<SpecAction>}
     */
    private function withoutDocumented(array $actions, SpecPath $target): array
    {
        if ($actions === []) {
            return [[], []];
        }

        $index = $this->findAction->index();
        $keep = [];
        $skipped = [];
        foreach ($actions as $action) {
            $elsewhere = array_values(array_filter(
                $index[$action->id] ?? [],
                static fn (SpecAction $a): bool => $a->path === null || ! $a->path->equals($target),
            ));
            if ($elsewhere !== []) {
                $skipped[] = $elsewhere[0];
            } else {
                $keep[] = $action;
            }
        }

        return [$keep, $skipped];
    }
}
