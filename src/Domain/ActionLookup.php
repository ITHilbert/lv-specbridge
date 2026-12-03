<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Treffer einer Aktionssuche. Bei mehreren Fundstellen ist ambiguous = true;
 * candidates enthält dann alle.
 */
final readonly class ActionLookup
{
    /**
     * @param  list<SpecAction>  $candidates
     */
    public function __construct(
        public SpecAction $action,
        public array $candidates,
    ) {}

    public function isAmbiguous(): bool
    {
        return count($this->candidates) > 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->action->toArray(),
            'ambiguous' => $this->isAmbiguous(),
            'candidates' => array_map(static fn (SpecAction $a): array => $a->toArray(), $this->candidates),
        ];
    }
}
