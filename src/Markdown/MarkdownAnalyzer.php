<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Markdown;

use ITHilbert\SpecBridge\Domain\ActionId;
use ITHilbert\SpecBridge\Domain\RenderedSpec;
use ITHilbert\SpecBridge\Domain\SpecAction;
use ITHilbert\SpecBridge\Domain\SpecHeading;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

/**
 * Wertet eine Spec aus: rendert sicheres HTML (Roh-HTML wird entfernt,
 * unsichere Links blockiert) und ordnet Aktionsmarker den Überschriften zu.
 *
 * Marker-Syntax (eigene Zeile, beliebig viele je Abschnitt):
 *   <!-- spec-action: customers.delete -->
 * Ein Marker gehört zur nächsten vorausgehenden Überschrift. Marker in
 * Codeblöcken sind Text und zählen nicht.
 *
 * Überschriften bekommen im HTML id="sb-h-N", data-line und – falls
 * vorhanden – data-spec-actions="id1 id2".
 */
final class MarkdownAnalyzer
{
    public const MARKER_PATTERN = '/<!--\s*spec-action:\s*('.ActionId::PATTERN.')\s*-->/';

    /** Status-Marker, z. B. <!-- spec-status: ungeprueft --> (Bestandsaufnahme). */
    public const STATUS_PATTERN = '/<!--\s*spec-status:\s*([a-z_-]{1,32})\s*-->/';

    private readonly Environment $environment;

    public function __construct()
    {
        $this->environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 50,
        ]);
        $this->environment->addExtension(new CommonMarkCoreExtension);
        $this->environment->addExtension(new GithubFlavoredMarkdownExtension);
    }

    public function analyze(string $markdown): RenderedSpec
    {
        $document = (new MarkdownParser($this->environment))->parse($markdown);

        [$headings, $actions, $status, $links] = $this->collectStructure($document);

        $html = (new HtmlRenderer($this->environment))->renderDocument($document)->getContent();

        return new RenderedSpec($html, $headings, $actions, $status, $links);
    }

    /**
     * @return array{0: list<SpecHeading>, 1: list<SpecAction>, 2: ?string, 3: list<array{url: string, line: ?int}>}
     */
    private function collectStructure(Document $document): array
    {
        $links = [];
        /** @var list<array{node: Heading, id: string, text: string, actions: list<string>}> $headings */
        $headings = [];
        $actions = [];
        $current = null;
        $status = null;

        $walker = $document->walker();
        while ($event = $walker->next()) {
            if (! $event->isEntering()) {
                continue;
            }

            $node = $event->getNode();

            if ($node instanceof Link) {
                $links[] = ['url' => $node->getUrl(), 'line' => $this->lineOf($node)];

                continue;
            }

            if ($node instanceof Heading) {
                $headings[] = [
                    'node' => $node,
                    'id' => 'sb-h-'.(count($headings) + 1),
                    'text' => $this->plainText($node),
                    'actions' => [],
                ];
                $current = array_key_last($headings);

                continue;
            }

            if ($node instanceof HtmlBlock && $status === null && preg_match(self::STATUS_PATTERN, $node->getLiteral(), $statusMatch) === 1) {
                $status = $statusMatch[1];
            }

            if ($node instanceof HtmlBlock && preg_match_all(self::MARKER_PATTERN, $node->getLiteral(), $matches) > 0) {
                foreach ($matches[1] as $actionId) {
                    $heading = $current === null ? null : $headings[$current];
                    $actions[] = new SpecAction($actionId, $heading['id'] ?? null, $heading['text'] ?? null, $node->getStartLine());
                    if ($current !== null) {
                        $headings[$current]['actions'][] = $actionId;
                    }
                }
            }
        }

        $result = [];
        foreach ($headings as $heading) {
            $node = $heading['node'];
            $node->data->set('attributes/id', $heading['id']);
            if ($node->getStartLine() !== null) {
                $node->data->set('attributes/data-line', (string) $node->getStartLine());
            }
            if ($heading['actions'] !== []) {
                $node->data->set('attributes/data-spec-actions', implode(' ', array_unique($heading['actions'])));
            }

            $result[] = new SpecHeading($heading['id'], $node->getLevel(), $heading['text'], $node->getStartLine(), array_values(array_unique($heading['actions'])));
        }

        return [$result, $actions, $status, $links];
    }

    /**
     * Inline-Knoten kennen ihre Zeile nicht; maßgeblich ist der umgebende Block.
     */
    private function lineOf(Node $node): ?int
    {
        for ($current = $node; $current !== null; $current = $current->parent()) {
            if ($current instanceof AbstractBlock && $current->getStartLine() !== null) {
                return $current->getStartLine();
            }
        }

        return null;
    }

    private function plainText(Node $node): string
    {
        $text = '';
        $walker = $node->walker();
        while ($event = $walker->next()) {
            $child = $event->getNode();
            if ($event->isEntering() && $child instanceof StringContainerInterface) {
                $text .= $child->getLiteral();
            }
        }

        return trim($text);
    }
}
