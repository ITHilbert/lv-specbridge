<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Ergebnis der Markdown-Auswertung: sicheres HTML plus Struktur.
 */
final readonly class RenderedSpec
{
    /**
     * @param  list<SpecHeading>  $headings
     * @param  list<SpecAction>  $actions
     * @param  list<array{url: string, line: ?int}>  $links  alle Link-Ziele, unaufgelöst
     */
    public function __construct(
        public string $html,
        public array $headings,
        public array $actions,
        public ?string $status = null,
        public array $links = [],
    ) {}

    /**
     * Links auf andere Specs, relativ zu $from aufgelöst, je Ziel einmal (erste Fundstelle).
     *
     * @param  list<string>  $extensions
     * @return list<array{path: SpecPath, line: ?int}>
     */
    public function specLinks(SpecPath $from, array $extensions): array
    {
        $result = [];
        foreach ($this->links as $link) {
            $target = SpecLinkTarget::resolve($from, $link['url'], $extensions);
            if ($target !== null && ! isset($result[$target->value])) {
                $result[$target->value] = ['path' => $target, 'line' => $link['line']];
            }
        }

        return array_values($result);
    }

    public function title(): ?string
    {
        foreach ($this->headings as $heading) {
            if ($heading->level === 1) {
                return $heading->text;
            }
        }

        return $this->headings[0]->text ?? null;
    }

    /**
     * @return array{html: string, headings: list<array<string, mixed>>, actions: list<array<string, mixed>>, status: ?string}
     */
    public function toArray(): array
    {
        return [
            'html' => $this->html,
            'headings' => array_map(static fn (SpecHeading $h): array => $h->toArray(), $this->headings),
            'actions' => array_map(static fn (SpecAction $a): array => $a->toArray(), $this->actions),
            'status' => $this->status,
        ];
    }
}
