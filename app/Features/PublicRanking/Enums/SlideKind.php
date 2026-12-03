<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Enums;

enum SlideKind: string
{
    case Standings = 'standings';
    case LatestResults = 'latest_results';
    case UpcomingEvents = 'upcoming_events';
    case SemsIntro = 'sems_intro';
    case Partners = 'partners';
    case Credits = 'credits';
    case Image = 'image';

    /**
     * @return array<int, self>
     */
    public static function builtIns(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $kind): bool => $kind->isBuiltIn()));
    }

    public function isBuiltIn(): bool
    {
        return $this !== self::Image;
    }

    public function canBeTurnedOff(): bool
    {
        return $this !== self::Standings;
    }

    public function defaultSeconds(): int
    {
        return match ($this) {
            self::Standings => 25,
            self::LatestResults, self::UpcomingEvents => 15,
            self::SemsIntro, self::Partners, self::Image => 10,
            self::Credits => 8,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Standings => 'Standings',
            self::LatestResults => 'Latest results',
            self::UpcomingEvents => 'Coming up',
            self::SemsIntro => 'SEMS introduction',
            self::Partners => 'Official partnership',
            self::Credits => 'Made by JPG',
            self::Image => 'Image',
        };
    }
}
