<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

final readonly class WorkingCopyStatus
{
    /**
     * @param  list<string>  $changedPaths  Dateien, in denen Kopie und Quelle abweichen
     */
    public function __construct(
        public bool $exists,
        public ?string $syncedAt,
        public bool $sourceChanged,
        public array $changedPaths,
    ) {}
}
