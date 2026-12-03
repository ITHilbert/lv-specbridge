<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Fundstelle eines Markers <!-- spec-action: id --> in einer Spec.
 * headingId ist null, wenn der Marker vor der ersten Überschrift steht.
 */
final readonly class SpecAction
{
    public function __construct(
        public string $id,
        public ?string $headingId,
        public ?string $headingText,
        public ?int $line,
        public ?SpecPath $path = null,
    ) {}

    public function withPath(SpecPath $path): self
    {
        return new self($this->id, $this->headingId, $this->headingText, $this->line, $path);
    }

    /**
     * @return array{id: string, path: ?string, heading_id: ?string, heading: ?string, line: ?int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'path' => $this->path?->value,
            'heading_id' => $this->headingId,
            'heading' => $this->headingText,
            'line' => $this->line,
        ];
    }
}
