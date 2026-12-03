<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Inhalt einer Spec-Datei samt Versionskennung (ETag = SHA-256 des Inhalts).
 */
final readonly class SpecDocument
{
    public function __construct(
        public SpecPath $path,
        public string $content,
        public string $etag,
        public ?int $modifiedAt,
    ) {}

    public static function etagFor(string $content): string
    {
        return hash('sha256', $content);
    }

    public function modifiedAtIso(): ?string
    {
        return $this->modifiedAt === null ? null : date(DATE_ATOM, $this->modifiedAt);
    }
}
