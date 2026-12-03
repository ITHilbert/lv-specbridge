<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Eine gelesene Spec mit Rohinhalt und gerenderter Fassung – Antwort von GET/PUT/POST /spec.
 */
final readonly class SpecView
{
    public function __construct(
        public SpecDocument $document,
        public RenderedSpec $rendered,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'path' => $this->document->path->value,
            'level' => SpecLevel::of($this->document->path)->value,
            'module' => SpecLevel::moduleOf($this->document->path),
            'title' => $this->rendered->title(),
            'content' => $this->document->content,
            'etag' => $this->document->etag,
            'modified_at' => $this->document->modifiedAtIso(),
            ...$this->rendered->toArray(),
        ];
    }
}
