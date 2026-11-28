<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

use App\Features\Directory\Contracts\VenueList;
use App\Features\Events\Exceptions\EventValidationException;
use Carbon\CarbonImmutable;

final readonly class SessionRules
{
    private const int MAX_LABEL_LENGTH = 255;

    public function __construct(private VenueList $venues) {}

    public function assertSchedule(?int $venueId, CarbonImmutable $startsAt, ?CarbonImmutable $endsAt): void
    {
        if ($venueId !== null && ! $this->venues->exists($venueId)) {
            throw EventValidationException::field('venue_id', 'The selected venue does not exist.');
        }

        if ($endsAt instanceof CarbonImmutable && $endsAt->lessThanOrEqualTo($startsAt)) {
            throw EventValidationException::field('ends_at', 'The end time must be after the start time.');
        }
    }

    public function normalizedLabel(?string $label): ?string
    {
        if ($label === null || trim($label) === '') {
            return null;
        }

        if (mb_strlen(trim($label)) > self::MAX_LABEL_LENGTH) {
            throw EventValidationException::field('label', 'The label must be at most 255 characters.');
        }

        return trim($label);
    }

    public function normalizedDayNumber(?string $dayNumber): ?string
    {
        if ($dayNumber === null || trim($dayNumber) === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})(?:\.(\d)0*)?$/', trim($dayNumber), $matches) !== 1) {
            throw EventValidationException::field('day_number', 'The day number must be a number from 0 to 99.9 with at most one decimal.');
        }

        return $matches[1].'.'.($matches[2] ?? '0');
    }

    /**
     * @return array<int, string> Venue names keyed by id
     */
    public function venueOptions(): array
    {
        $options = [];

        foreach ($this->venues->all() as $venue) {
            $options[$venue->id] = $venue->name;
        }

        return $options;
    }

    public function venueName(?int $venueId): ?string
    {
        return $venueId === null ? null : $this->venues->find($venueId)?->name;
    }
}
