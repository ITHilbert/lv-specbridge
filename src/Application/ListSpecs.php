<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\Exceptions\SpecBridgeException;
use ITHilbert\SpecBridge\Domain\RenderedSpec;
use ITHilbert\SpecBridge\Domain\SpecAction;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Markdown\MarkdownAnalyzer;

/**
 * Übersicht aller Specs mit Titel und Aktionen. Grundlage für den
 * projektweiten Aktionsindex und die Dateiliste der Erweiterung.
 */
final class ListSpecs
{
    public function __construct(
        private readonly SpecStorage $storage,
        private readonly MarkdownAnalyzer $analyzer,
    ) {}

    /**
     * @return list<array{path: SpecPath, title: ?string, status: ?string, actions: list<SpecAction>, rendered: RenderedSpec}>
     */
    public function __invoke(): array
    {
        $entries = [];
        foreach ($this->storage->all() as $path) {
            try {
                $rendered = $this->analyzer->analyze($this->storage->read($path)->content);
            } catch (SpecBridgeException) {
                // Zwischen Auflisten und Lesen gelöscht oder ersetzt: auslassen.
                continue;
            }

            $entries[] = [
                'path' => $path,
                'title' => $rendered->title(),
                'status' => $rendered->status,
                'actions' => array_map(static fn (SpecAction $a): SpecAction => $a->withPath($path), $rendered->actions),
                'rendered' => $rendered,
            ];
        }

        return $entries;
    }
}
