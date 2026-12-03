<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

final readonly class SpecHeading
{
    /**
     * @param  list<string>  $actions  IDs der Aktionen, die zu diesem Abschnitt gehören
     */
    public function __construct(
        public string $id,
        public int $level,
        public string $text,
        public ?int $line,
        public array $actions,
    ) {}

    /**
     * @return array{id: string, level: int, text: string, line: ?int, actions: list<string>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'level' => $this->level,
            'text' => $this->text,
            'line' => $this->line,
            'actions' => $this->actions,
        ];
    }
}
