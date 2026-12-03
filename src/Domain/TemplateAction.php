<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Aktion einer Seite für die Vorlage (ID aus data-spec-action, Beschriftung des Elements).
 */
final readonly class TemplateAction
{
    public function __construct(
        public string $id,
        public string $label,
    ) {}

    /**
     * @param  mixed  $raw  Liste von {id, label}
     * @return list<self>
     */
    public static function listFrom(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $actions = [];
        $seen = [];
        foreach ($raw as $entry) {
            if (! is_array($entry) || ! is_string($entry['id'] ?? null) || ! ActionId::isValid($entry['id'])) {
                continue;
            }
            if (isset($seen[$entry['id']])) {
                continue;
            }
            $seen[$entry['id']] = true;
            $label = is_string($entry['label'] ?? null) && trim($entry['label']) !== '' ? $entry['label'] : $entry['id'];
            $actions[] = new self($entry['id'], $label);
        }

        return $actions;
    }
}
