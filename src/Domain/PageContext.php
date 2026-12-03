<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

final readonly class PageContext
{
    /**
     * @param  list<array{path: string, title: ?string, exists: bool}>  $domains  von der Feature-Spec verlinkte Domain-Specs
     * @param  list<array{path: string, title: ?string}>  $global
     */
    public function __construct(
        public RouteSpecMatch $match,
        public array $domains,
        public array $global,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->match->toArray(),
            'domains' => $this->domains,
            'global' => $this->global,
        ];
    }
}
