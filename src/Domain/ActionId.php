<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

use ITHilbert\SpecBridge\Domain\Exceptions\ValidationFailedException;

/**
 * Stabile ID einer Aktion, z. B. "customers.delete". Verbindet
 * <!-- spec-action: … --> im Markdown mit data-spec-action="…" im DOM.
 */
final readonly class ActionId
{
    public const PATTERN = '[A-Za-z0-9_.:\-]{1,128}';

    private function __construct(public string $value) {}

    public static function fromString(string $id): self
    {
        if (! self::isValid($id)) {
            throw new ValidationFailedException(['id' => ["Ungültige Aktions-ID „{$id}“. Erlaubt: A–Z, a–z, 0–9, „_“, „.“, „:“, „-“ (max. 128 Zeichen)."]]);
        }

        return new self($id);
    }

    public static function isValid(string $id): bool
    {
        return preg_match('/^'.self::PATTERN.'$/', $id) === 1;
    }
}
