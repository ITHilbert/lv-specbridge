<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\View;

use ITHilbert\SpecBridge\SpecBridgeConfig;

/**
 * Hinter der Blade-Direktive @specAction('customers.delete'):
 * gibt data-spec-action="…" nur aus, wenn SpecBridge aktiv ist.
 * Außerhalb der Entwicklung bleibt das Markup unverändert.
 */
final class SpecActionAttribute
{
    public function __construct(private readonly SpecBridgeConfig $config) {}

    public function render(string $actionId): string
    {
        if (! $this->config->isActive()) {
            return '';
        }

        return 'data-spec-action="'.htmlspecialchars($actionId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
    }
}
