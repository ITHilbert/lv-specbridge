<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Contracts\SpecStorage;
use ITHilbert\SpecBridge\Domain\SpecDocument;
use ITHilbert\SpecBridge\Domain\SpecView;
use ITHilbert\SpecBridge\Markdown\MarkdownAnalyzer;
use ITHilbert\SpecBridge\SpecBridgeConfig;

/**
 * Baut die Antwort zu einer Spec: Auswertung plus Links auf andere Specs mit "exists".
 */
final class MakeSpecView
{
    public function __construct(
        private readonly SpecStorage $storage,
        private readonly MarkdownAnalyzer $analyzer,
        private readonly SpecBridgeConfig $config,
    ) {}

    public function __invoke(SpecDocument $document): SpecView
    {
        $rendered = $this->analyzer->analyze($document->content);

        $links = array_map(fn (array $link): array => [
            'path' => $link['path']->value,
            'exists' => $this->storage->exists($link['path']),
            'line' => $link['line'],
        ], $rendered->specLinks($document->path, $this->config->extensions()));

        return new SpecView($document, $rendered, $links);
    }
}
