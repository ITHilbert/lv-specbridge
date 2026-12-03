<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

final readonly class CheckFinding
{
    public function __construct(
        public FindingLevel $level,
        public string $subject,
        public string $message,
    ) {}
}
