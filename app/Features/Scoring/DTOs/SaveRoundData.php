<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class SaveRoundData
{
    /**
     * @param  list<int>  $entryOrder  Event entry ids in performance order
     * @param  list<RoundSideData>  $sides  The two sides of a match, side 1 first; empty for a ranked round
     */
    public function __construct(
        public ?int $id,
        public int $eventId,
        public string $name,
        public int $sequence,
        public RoundKind $kind,
        public array $entryOrder,
        public RoundFormat $format = RoundFormat::Ranked,
        public ?int $venueId = null,
        public ?CarbonImmutable $startsAt = null,
        public ?CarbonImmutable $endsAt = null,
        public ?string $dayNumber = null,
        public array $sides = [],
        public ?int $weight = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(array $data, ?int $id = null): self
    {
        $sequence = self::integer($data['sequence'] ?? null, 'sequence');
        $name = trim(self::text($data['name'] ?? '', 'name'));
        $format = RoundFormat::tryFrom(is_string($data['format'] ?? null) ? $data['format'] : RoundFormat::Ranked->value)
            ?? throw InvalidRoundException::invalidField('format');

        return new self(
            id: $id,
            eventId: self::integer($data['event_id'] ?? null, 'event_id'),
            name: $name === '' ? 'Round '.$sequence : $name,
            sequence: $sequence,
            kind: RoundKind::tryFrom(self::text($data['kind'] ?? null, 'kind')) ?? throw InvalidRoundException::invalidField('kind'),
            entryOrder: self::integers($data['entry_order'] ?? null, 'entry_order'),
            format: $format,
            venueId: self::optionalInteger($data['venue_id'] ?? null, 'venue_id'),
            startsAt: self::moment($data['starts_at'] ?? null, 'starts_at'),
            endsAt: self::moment($data['ends_at'] ?? null, 'ends_at'),
            dayNumber: is_scalar($data['day_number'] ?? null) && trim((string) $data['day_number']) !== '' ? trim((string) $data['day_number']) : null,
            sides: $format === RoundFormat::Match ? self::sides($data) : [],
            weight: self::optionalInteger($data['weight'] ?? null, 'weight'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<RoundSideData>
     */
    private static function sides(array $data): array
    {
        $sides = [];

        foreach (RoundSideData::SIDES as $side) {
            $choice = $data['side_'.$side] ?? null;

            if (is_string($choice) && $choice !== '') {
                $sides[] = RoundSideData::fromChoice($side, $choice);
            }
        }

        return $sides;
    }

    private static function text(mixed $value, string $field): string
    {
        return is_string($value) ? $value : throw InvalidRoundException::invalidField($field);
    }

    private static function integer(mixed $value, string $field): int
    {
        if (! is_int($value) && ! is_string($value)) {
            throw InvalidRoundException::invalidField($field);
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer === false ? throw InvalidRoundException::invalidField($field) : $integer;
    }

    private static function optionalInteger(mixed $value, string $field): ?int
    {
        return $value === null || $value === '' ? null : self::integer($value, $field);
    }

    private static function moment(mixed $value, string $field): ?CarbonImmutable
    {
        if ($value instanceof CarbonImmutable) {
            return $value->utc();
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'UTC')->utc();
        } catch (Throwable) {
            throw InvalidRoundException::invalidField($field);
        }
    }

    /**
     * @return list<int>
     */
    private static function integers(mixed $value, string $field): array
    {
        if ($value === null) {
            return [];
        }

        if (! is_array($value)) {
            throw InvalidRoundException::invalidField($field);
        }

        $integers = [];

        foreach ($value as $item) {
            $integers[] = self::integer($item, $field);
        }

        return $integers;
    }
}
