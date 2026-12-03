<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

final readonly class PageContext
{
    /**
     * @param  array{name: string, specs: list<array{path: string, title: ?string, exists: bool}>}|null  $module
     * @param  list<array{path: string, title: ?string}>  $global
     */
    public function __construct(
        public RouteSpecMatch $match,
        public ?array $module,
        public array $global,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->match->toArray(),
            'module' => $this->module,
            'global' => $this->global,
        ];
    }
}
