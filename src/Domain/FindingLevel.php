<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

enum FindingLevel: string
{
    case Error = 'error';
    case Warning = 'warning';
    case Notice = 'notice';
}
