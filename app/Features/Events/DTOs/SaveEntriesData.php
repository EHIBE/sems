<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use Illuminate\Support\Arr;

final readonly class SaveEntriesData
{
    /**
     * @param  array<int, EntryInputData>  $entries
     */
    public function __construct(
        public int $eventId,
        public array $entries,
    ) {}

    /**
     * @param  array<array-key, mixed>  $rows
     */
    public static function fromForm(int $eventId, array $rows): self
    {
        $entries = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            /** @var array<string, mixed> $row */
            $team = Arr::get($row, 'team_id');
            $label = Arr::get($row, 'label');

            if (! is_int($team) && (! is_string($team) || ! ctype_digit($team))) {
                continue;
            }

            $entries[] = new EntryInputData(
                teamId: (int) $team,
                label: is_string($label) ? $label : null,
            );
        }

        return new self($eventId, $entries);
    }
}
