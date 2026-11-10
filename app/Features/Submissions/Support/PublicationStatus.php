<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Submissions\Enums\VersionState;
use Carbon\CarbonImmutable;

enum PublicationStatus: string
{
    case Published = 'published';
    case Scheduled = 'scheduled';
    case NotPublished = 'not_published';

    public static function forVersion(?int $roundId, VersionState $state, ?CarbonImmutable $releaseAt, ?CarbonImmutable $publishedAt): ?self
    {
        if ($roundId !== null || ! $state->isOfficial()) {
            return null;
        }

        return self::of($releaseAt, $publishedAt);
    }

    public static function of(?CarbonImmutable $releaseAt, ?CarbonImmutable $publishedAt): self
    {
        if ($publishedAt instanceof CarbonImmutable) {
            return self::Published;
        }

        return $releaseAt instanceof CarbonImmutable ? self::Scheduled : self::NotPublished;
    }

    public function label(?CarbonImmutable $releaseAt): string
    {
        return match ($this) {
            self::Published => 'Published',
            self::Scheduled => 'Release at '.$releaseAt?->setTimezone(DisplayTime::timezone())->format('j M H:i'),
            self::NotPublished => 'Not published',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Published => 'success',
            self::Scheduled => 'info',
            self::NotPublished => 'gray',
        };
    }
}
