<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Domain\Exceptions\ContentTooLargeException;
use ITHilbert\SpecBridge\Domain\Exceptions\ValidationFailedException;
use ITHilbert\SpecBridge\SpecBridgeConfig;

/**
 * Prüft Spec-Inhalte vor dem Schreiben oder Rendern: Größe und UTF-8.
 */
final class ContentGuard
{
    public function __construct(private readonly SpecBridgeConfig $config) {}

    public function assertAcceptable(string $content): void
    {
        $max = $this->config->maxBytes();
        if (strlen($content) > $max) {
            throw new ContentTooLargeException("Die Spezifikation ist größer als {$max} Bytes.");
        }

        if (! mb_check_encoding($content, 'UTF-8')) {
            throw new ValidationFailedException(['content' => ['Der Inhalt ist kein gültiges UTF-8.']]);
        }
    }
}
