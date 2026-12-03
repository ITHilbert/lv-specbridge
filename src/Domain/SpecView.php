<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Eine gelesene Spec mit Rohinhalt und gerenderter Fassung – Antwort von GET/PUT/POST /spec.
 */
final readonly class SpecView
{
    /**
     * @param  list<array{path: string, exists: bool, line: ?int}>  $links  Links auf andere Specs
     */
    public function __construct(
        public SpecDocument $document,
        public RenderedSpec $rendered,
        public array $links = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'path' => $this->document->path->value,
            'kind' => SpecKind::of($this->document->path)->value,
            'outside' => SpecKind::isOutside($this->document->path),
            'title' => $this->rendered->title(),
            'content' => $this->document->content,
            'etag' => $this->document->etag,
            'modified_at' => $this->document->modifiedAtIso(),
            'links' => $this->links,
            ...$this->rendered->toArray(),
        ];
    }
}
