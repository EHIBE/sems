<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use Carbon\CarbonImmutable;

final readonly class PublicSessionData
{
    /**
     * @param  list<string>  $teamCodes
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
        public ?CarbonImmutable $rescheduledAt,
    ) {}

    /**
     * @return array{starts_at: string, ends_at: string|null, label: string|null, day: float|null, venue: string|null, event: string, category: string, scored: bool, teams: list<string>, rescheduled_at: string|null}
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
            'rescheduled_at' => $this->rescheduledAt?->utc()->toIso8601String(),
        ];
    }
}
