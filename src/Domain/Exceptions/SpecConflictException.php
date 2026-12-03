<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain\Exceptions;

use ITHilbert\SpecBridge\Domain\ErrorCode;
use ITHilbert\SpecBridge\Domain\SpecDocument;

/**
 * Die Datei wurde seit dem Laden verändert. Der aktuelle Stand wird mitgeliefert,
 * damit der Client beide Fassungen anzeigen kann.
 */
final class SpecConflictException extends SpecBridgeException
{
    public function __construct(public readonly SpecDocument $current)
    {
        parent::__construct("Die Spezifikation „{$current->path->value}“ wurde zwischenzeitlich außerhalb des Editors geändert.");
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::SpecConflict;
    }

    public function details(): array
    {
        return [
            'path' => $this->current->path->value,
            'content' => $this->current->content,
            'etag' => $this->current->etag,
            'modified_at' => $this->current->modifiedAtIso(),
        ];
    }
}
