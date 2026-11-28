<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use App\Features\Events\Exceptions\EventValidationException;
use Illuminate\Support\Arr;

final readonly class AssignVolunteersData
{
    /**
     * @param  array<int, VolunteerInputData>  $volunteers
     */
    public function __construct(
        public int $eventId,
        public array $volunteers,
    ) {}

    /**
     * @param  array<array-key, mixed>  $rows
     */
    public static function fromForm(int $eventId, array $rows): self
    {
        $volunteers = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            /** @var array<string, mixed> $row */
            $user = Arr::get($row, 'user_id');

            if (! is_int($user) && (! is_string($user) || ! ctype_digit($user))) {
                continue;
            }

            $isPrimary = (bool) Arr::get($row, 'is_primary', false);
            $roundIds = self::roundIds(Arr::get($row, 'round_ids'));

            foreach ($roundIds === [] ? [null] : $roundIds as $roundId) {
                $volunteers[] = new VolunteerInputData((int) $user, $isPrimary, $roundId);
            }
        }

        return new self($eventId, $volunteers);
    }

    /**
     * @return list<int>
     */
    private static function roundIds(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $ids = [];

        foreach ($value as $roundId) {
            if (! is_int($roundId) && (! is_string($roundId) || ! ctype_digit($roundId))) {
                throw EventValidationException::field('volunteers', 'A volunteer can be assigned only to a round of this event.');
            }

            $ids[(int) $roundId] = (int) $roundId;
        }

        return array_values($ids);
    }
}
