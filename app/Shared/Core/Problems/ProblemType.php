<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

enum ProblemType: string
{
    case Unauthenticated = 'unauthenticated';
    case Forbidden = 'forbidden';
    case VersionConflict = 'version-conflict';
    case IdempotencyKeyReused = 'idempotency-key-reused';
    case ValidationFailed = 'validation-failed';
    case RoundLocked = 'round-locked';
    case NotFound = 'not-found';
    case RateLimited = 'rate-limited';
    case PayloadTooLarge = 'payload-too-large';
    case UnsupportedMediaType = 'unsupported-media-type';
    case ServerError = 'server-error';

    public function status(): int
    {
        return match ($this) {
            self::Unauthenticated => 401,
            self::Forbidden => 403,
            self::VersionConflict, self::RoundLocked => 409,
            self::IdempotencyKeyReused, self::ValidationFailed => 422,
            self::NotFound => 404,
            self::RateLimited => 429,
            self::PayloadTooLarge => 413,
            self::UnsupportedMediaType => 415,
            self::ServerError => 500,
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::Unauthenticated => 'Unauthenticated',
            self::Forbidden => 'Forbidden',
            self::VersionConflict => 'Version conflict',
            self::IdempotencyKeyReused => 'Idempotency key reused',
            self::ValidationFailed => 'Validation failed',
            self::RoundLocked => 'Round locked',
            self::NotFound => 'Not found',
            self::RateLimited => 'Rate limited',
            self::PayloadTooLarge => 'Payload too large',
            self::UnsupportedMediaType => 'Unsupported media type',
            self::ServerError => 'Server error',
        };
    }
}
