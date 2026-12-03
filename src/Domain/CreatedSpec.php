<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

final readonly class CreatedSpec
{
    /**
     * @param  list<array{id: string, path: ?string}>  $skippedActions
     */
    public function __construct(
        public SpecView $view,
        public array $skippedActions,
        public bool $mapped,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->view->toArray(),
            'skipped_actions' => $this->skippedActions,
            'mapped' => $this->mapped,
        ];
    }
}
