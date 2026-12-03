<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge;

final class SpecBridge
{
    public const VERSION = '0.1.0';

    /** Version des HTTP-Vertrags; die Erweiterung prüft sie über GET /status. */
    public const API_VERSION = 1;
}
