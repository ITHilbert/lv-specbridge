<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use Illuminate\Routing\Router;
use ITHilbert\SpecBridge\Contracts\RouteMap;
use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\CheckFinding;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecBridgeException;
use ITHilbert\SpecBridge\Domain\FindingLevel;
use ITHilbert\SpecBridge\Domain\ResolveReason;
use ITHilbert\SpecBridge\Domain\RouteSpecMatch;
use ITHilbert\SpecBridge\Domain\SpecAction;
use ITHilbert\SpecBridge\Domain\SpecKind;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\SpecBridgeConfig;

/**
 * Konsistenzprüfung für specbridge:check: ungültige oder ins Leere zeigende
 * Zuordnungen, Zuordnungen auf Nicht-Feature-Specs, Einträge in routes.json für
 * unbekannte Routen, doppelte Aktions-IDs, veraltete Routen-Tabellen, Specs
 * außerhalb von global/, domain/ und features/, kaputte Links und – auf
 * Wunsch – ungeprüfte Specs.
 */
final class CheckSpecs
{
    public function __construct(
        private readonly Router $router,
        private readonly SpecStorage $storage,
        private readonly RouteMap $routeMap,
        private readonly ResolveRouteSpec $resolver,
        private readonly FindAction $findAction,
        private readonly ListSpecs $listSpecs,
        private readonly SpecBridgeConfig $config,
    ) {}

    /**
     * @return list<CheckFinding>
     */
    public function __invoke(bool $includeUnreviewed = false): array
    {
        $findings = [];

        if (! is_dir($this->storage->basePath())) {
            $findings[] = new CheckFinding(FindingLevel::Warning, $this->storage->basePath(), 'Das Spec-Verzeichnis existiert nicht.');
        }

        $problem = $this->routeMap->problem();
        if ($problem !== null) {
            $findings[] = new CheckFinding(FindingLevel::Error, 'routes.json', $problem);
        }

        $knownNames = [];
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $label = $route->getName() ?? implode('|', $route->methods()).' /'.ltrim($route->uri(), '/');
            if ($route->getName() !== null) {
                $knownNames[$route->getName()] = true;
            }

            $match = $this->resolver->describe($route);
            if ($match->reason === ResolveReason::InvalidMapping) {
                $findings[] = new CheckFinding(FindingLevel::Error, $label, (string) $match->message);
            } elseif ($match->reason === ResolveReason::Mapped && ! $match->specExists) {
                $findings[] = new CheckFinding(FindingLevel::Error, $label, "Datei „{$match->specPath}“ fehlt.");
            } elseif ($match->reason === ResolveReason::Mapped) {
                $kind = $this->kindOf((string) $match->specPath);
                if ($kind !== null && $kind !== SpecKind::Feature) {
                    $findings[] = new CheckFinding(FindingLevel::Warning, $label, "Zugeordnet ist die {$kind->value}-Spec „{$match->specPath}“; Routen gehören zu einer Feature-Spec unter features/.");
                }
                $stale = $this->staleRouteTable($match);
                if ($stale !== null) {
                    $findings[] = new CheckFinding(FindingLevel::Warning, $label, $stale);
                }
            }
        }

        foreach (array_keys($this->routeMap->all()) as $name) {
            if (! isset($knownNames[$name])) {
                $findings[] = new CheckFinding(FindingLevel::Warning, $name, 'routes.json nennt eine Route, die es nicht gibt.');
            }
        }

        foreach ($this->findAction->index() as $id => $occurrences) {
            if (count($occurrences) > 1) {
                $places = implode(', ', array_map(
                    static fn (SpecAction $a): string => ($a->path === null ? '?' : $a->path->value).':'.($a->line ?? '?'),
                    $occurrences,
                ));
                $findings[] = new CheckFinding(FindingLevel::Error, (string) $id, "Aktions-ID mehrfach vergeben: {$places}");
            }
        }

        $extensions = $this->config->extensions();
        foreach (($this->listSpecs)() as $entry) {
            $path = $entry['path'];

            if (SpecKind::isOutside($path)) {
                $findings[] = new CheckFinding(FindingLevel::Warning, $path->value, 'Liegt außerhalb von global/, domain/ und features/ (alte Struktur?). Bitte einordnen, siehe spec-format.md.');
            }

            foreach ($entry['rendered']->specLinks($path, $extensions) as $link) {
                if (! $this->storage->exists($link['path'])) {
                    $findings[] = new CheckFinding(FindingLevel::Warning, $path->value.':'.($link['line'] ?? '?'), "Link auf „{$link['path']->value}“ – diese Spec gibt es nicht.");
                }
            }

            if ($includeUnreviewed && $entry['status'] === 'ungeprueft') {
                $findings[] = new CheckFinding(FindingLevel::Notice, $path->value, 'Bestandsaufnahme, noch nicht geprüft.');
            }
        }

        return $findings;
    }

    private function kindOf(string $path): ?SpecKind
    {
        $extensions = $this->config->extensions();

        return SpecPath::isValid($path, $extensions) ? SpecKind::of(SpecPath::fromString($path, $extensions)) : null;
    }

    /**
     * Steht in der Spec eine Routen-Tabellenzeile für diese Route, muss die URI passen.
     */
    private function staleRouteTable(RouteSpecMatch $match): ?string
    {
        if ($match->routeName === null || $match->specPath === null) {
            return null;
        }

        try {
            $content = $this->storage->read($this->config->specPath($match->specPath))->content;
        } catch (SpecBridgeException) {
            return null;
        }

        $pattern = '/^\|\s*`'.preg_quote($match->routeName, '/').'`\s*\|[^|\n]*\|\s*`([^`]*)`\s*\|/m';
        if (preg_match($pattern, $content, $m) !== 1) {
            return null;
        }

        return $m[1] === $match->uri ? null : "Routen-Tabelle in „{$match->specPath}“ nennt URI „{$m[1]}“, die Route hat „{$match->uri}“.";
    }
}
