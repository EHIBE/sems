<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Exceptions\InvalidRoundException;

final readonly class SaveRoundData
{
    /**
     * @param  list<int>  $entryOrder  Event entry ids in performance order
     */
    public function __construct(
        public ?int $id,
        public int $eventId,
        public string $name,
        public int $sequence,
        public RoundKind $kind,
        public array $entryOrder,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(array $data, ?int $id = null): self
    {
        return new self(
            id: $id,
            eventId: self::integer($data['event_id'] ?? null, 'event_id'),
            name: trim(self::text($data['name'] ?? null, 'name')),
            sequence: self::integer($data['sequence'] ?? null, 'sequence'),
            kind: RoundKind::tryFrom(self::text($data['kind'] ?? null, 'kind')) ?? throw InvalidRoundException::invalidField('kind'),
            entryOrder: self::integers($data['entry_order'] ?? null, 'entry_order'),
        );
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
