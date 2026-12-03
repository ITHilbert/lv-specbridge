<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

final readonly class TemplateResult
{
    /**
     * @param  list<SpecAction>  $skippedActions  Aktionen, die schon in einer anderen Spec stehen
     */
    public function __construct(
        public string $content,
        public string $suggestedPath,
        public array $skippedActions,
    ) {}

    /**
     * @return list<array{id: string, path: ?string}>
     */
    public function skippedToArray(): array
    {
        return array_map(static fn (SpecAction $a): array => ['id' => $a->id, 'path' => $a->path?->value], $this->skippedActions);
    }
}
