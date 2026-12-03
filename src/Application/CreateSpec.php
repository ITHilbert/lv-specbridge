<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Contracts\RouteMap;
use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\CreatedSpec;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Domain\SpecView;
use ITHilbert\SpecBridge\Domain\TemplateAction;
use ITHilbert\SpecBridge\Markdown\MarkdownAnalyzer;

/**
 * Legt eine neue Spec an – mit mitgeschicktem Inhalt oder aus der Vorlage
 * ihrer Ebene. Bestehende Dateien werden nie überschrieben. Auf Wunsch wird
 * die Route in routes.json eingetragen, sofern sie noch keine Zuordnung hat.
 */
final class CreateSpec
{
    public function __construct(
        private readonly SpecStorage $storage,
        private readonly MarkdownAnalyzer $analyzer,
        private readonly ContentGuard $guard,
        private readonly BuildTemplate $buildTemplate,
        private readonly ResolveRouteSpec $resolver,
        private readonly RouteMap $routeMap,
    ) {}

    /**
     * @param  list<TemplateAction>  $actions
     */
    public function __invoke(
        SpecPath $path,
        ?string $content = null,
        ?string $title = null,
        ?string $routeName = null,
        array $actions = [],
        bool $mapRoute = false,
    ): CreatedSpec {
        $skipped = [];
        if ($content === null) {
            $template = ($this->buildTemplate)($path->value, $title, $routeName, $actions);
            $content = $template->content;
            $skipped = $template->skippedToArray();
        }

        $this->guard->assertAcceptable($content);
        $document = $this->storage->create($path, $content);

        return new CreatedSpec(
            new SpecView($document, $this->analyzer->analyze($document->content)),
            $skipped,
            $mapRoute && $routeName !== null && $this->mapRoute($routeName, $path),
        );
    }

    private function mapRoute(string $routeName, SpecPath $path): bool
    {
        $route = $this->resolver->routeByName($routeName);
        if ($route === null) {
            return false;
        }

        [$existing] = $this->resolver->mappingOf($route);
        if ($existing !== null) {
            return false;
        }

        return $this->routeMap->add($routeName, $path->value);
    }
}
