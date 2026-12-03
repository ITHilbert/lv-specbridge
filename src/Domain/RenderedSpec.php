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
     */
    public function __construct(
        public string $html,
        public array $headings,
        public array $actions,
        public ?string $status = null,
    ) {}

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
