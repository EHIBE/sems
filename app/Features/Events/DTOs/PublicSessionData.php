<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use Carbon\CarbonImmutable;

final readonly class PublicSessionData
{
    /**
     * @param  list<string>  $teamCodes  The teams that play in the session when it lists them, else the teams entered in the event
     * @param  list<array{team: string|null, label: string}>  $sides  The two sides of a match round, a side not known yet by its placeholder such as "Winner of Round 1"; empty otherwise
     * @param  string|null  $days  The days the whole event spans, such as "Day 1 to Day 5"
     */
    public function __construct(
        public CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public ?string $label,
        public ?float $dayNumber,
        public ?string $venueName,
        public string $eventName,
        public string $categoryName,
        public bool $isScored,
        public array $teamCodes,
        public bool $isMatchup,
        public ?CarbonImmutable $rescheduledAt,
        public array $sides = [],
        public ?string $days = null,
        public bool $isOpenToPublic = true,
    ) {}

    /**
     * @return array{starts_at: string, ends_at: string|null, label: string|null, day: float|null, venue: string|null, event: string, category: string, scored: bool, teams: list<string>, matchup: bool, rescheduled_at: string|null, sides: list<array{team: string|null, label: string}>, days: string|null, open_to_public: bool}
     */
    public function toArray(): array
    {
        return [
            'starts_at' => $this->startsAt->utc()->toIso8601String(),
            'ends_at' => $this->endsAt?->utc()->toIso8601String(),
            'label' => $this->label,
            'day' => $this->dayNumber,
            'venue' => $this->venueName,
            'event' => $this->eventName,
            'category' => $this->categoryName,
            'scored' => $this->isScored,
            'teams' => $this->teamCodes,
            'matchup' => $this->isMatchup,
            'rescheduled_at' => $this->rescheduledAt?->utc()->toIso8601String(),
            'sides' => $this->sides,
            'days' => $this->days,
            'open_to_public' => $this->isOpenToPublic,
        ];
    }
}
