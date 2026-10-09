<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use App\Features\Events\Exceptions\EventValidationException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Throwable;

final readonly class SaveSessionData
{
    public function __construct(
        public ?int $id,
        public int $eventId,
        public ?int $venueId,
        public CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public ?string $label,
        public ?string $dayNumber,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(array $data, int $eventId, ?int $id = null): self
    {
        $label = Arr::get($data, 'label');
        $dayNumber = Arr::get($data, 'day_number');

        return new self(
            id: $id,
            eventId: $eventId,
            venueId: self::venue($data),
            startsAt: self::moment($data, 'starts_at') ?? throw EventValidationException::field('starts_at', 'The start time is required.'),
            endsAt: self::moment($data, 'ends_at'),
            label: is_string($label) && trim($label) !== '' ? trim($label) : null,
            dayNumber: is_scalar($dayNumber) && trim((string) $dayNumber) !== '' ? trim((string) $dayNumber) : null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function venue(array $data): ?int
    {
        $venue = Arr::get($data, 'venue_id');

        if (is_int($venue)) {
            return $venue;
        }

        return is_string($venue) && ctype_digit($venue) ? (int) $venue : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function moment(array $data, string $key): ?CarbonImmutable
    {
        $value = Arr::get($data, $key);

        if ($value instanceof CarbonImmutable) {
            return $value->utc();
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'UTC')->utc();
        } catch (Throwable) {
            throw EventValidationException::field($key, 'The date and time are not valid.');
        }
    }
}
