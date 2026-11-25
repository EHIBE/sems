<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use App\Features\Events\Exceptions\EventValidationException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Throwable;

final readonly class SaveSessionData
{
    /**
     * @param  list<int>|null  $entryIds  The entries that play in the session, sorted and distinct. Null leaves them as they are
     */
    public function __construct(
        public ?int $id,
        public int $eventId,
        public ?int $venueId,
        public CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public ?string $label,
        public ?string $dayNumber,
        public ?array $entryIds = null,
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
            entryIds: self::entries($data),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<int>|null
     */
    private static function entries(array $data): ?array
    {
        if (! array_key_exists('entry_ids', $data)) {
            return null;
        }

        $ids = [];

        foreach (is_array($data['entry_ids']) ? $data['entry_ids'] : [] as $id) {
            if (! is_int($id) && (! is_string($id) || ! ctype_digit($id))) {
                throw EventValidationException::field('entry_ids', 'Pick only teams entered in this event.');
            }

            $ids[(int) $id] = (int) $id;
        }

        ksort($ids);

        return array_values($ids);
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
