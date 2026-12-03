<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Domain;

/**
 * Maschinenlesbare Fehlercodes der API (siehe docs/api.md).
 */
enum ErrorCode: string
{
    case InvalidPath = 'invalid_path';
    case SpecNotFound = 'spec_not_found';
    case SpecConflict = 'spec_conflict';
    case SpecExists = 'spec_exists';
    case RouteNotFound = 'route_not_found';
    case ActionNotFound = 'action_not_found';
    case ContentTooLarge = 'content_too_large';
    case ValidationFailed = 'validation_failed';
    case MissingHeader = 'missing_header';
    case OriginForbidden = 'origin_forbidden';
    case Unauthorized = 'unauthorized';
    case NotActive = 'not_active';
    case StorageError = 'storage_error';

    public function status(): int
    {
        return match ($this) {
            self::InvalidPath, self::ValidationFailed => 422,
            self::SpecNotFound, self::RouteNotFound, self::ActionNotFound, self::NotActive => 404,
            self::SpecConflict, self::SpecExists => 409,
            self::ContentTooLarge => 413,
            self::MissingHeader => 400,
            self::OriginForbidden => 403,
            self::Unauthorized => 401,
            self::StorageError => 500,
        };
    }
}
