<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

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

            $volunteers[] = new VolunteerInputData((int) $user, (bool) Arr::get($row, 'is_primary', false));
        }

        return new self($eventId, $volunteers);
    }
}
