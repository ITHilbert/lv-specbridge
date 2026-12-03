<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Ergebnis von resolve: welche Route zur URL passt und welche Spec ihr zugeordnet ist.
 */
final readonly class RouteSpecMatch
{
    /**
     * @param  list<string>  $methods
     */
    public function __construct(
        public ?string $routeName,
        public string $uri,
        public array $methods,
        public bool $isFallback,
        public ?string $controller,
        public ResolveReason $reason,
        public ?string $specPath = null,
        public ?MappingSource $source = null,
        public bool $specExists = false,
        public ?string $message = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'route' => [
                'name' => $this->routeName,
                'uri' => $this->uri,
                'methods' => $this->methods,
                'is_fallback' => $this->isFallback,
                'controller' => $this->controller,
            ],
            'spec' => $this->specPath === null ? null : [
                'path' => $this->specPath,
                'exists' => $this->specExists,
                'source' => $this->source?->value,
            ],
            'reason' => $this->reason->value,
            'message' => $this->message,
        ];
    }
}
