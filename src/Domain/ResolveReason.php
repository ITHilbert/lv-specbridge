<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

enum ResolveReason: string
{
    case Mapped = 'mapped';
    case NoMapping = 'no_mapping';
    case InvalidMapping = 'invalid_mapping';
}
