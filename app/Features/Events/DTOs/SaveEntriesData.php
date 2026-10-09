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
            $department = Arr::get($row, 'department_id');
            $label = Arr::get($row, 'label');

            if (! is_int($department) && (! is_string($department) || ! ctype_digit($department))) {
                continue;
            }

            $entries[] = new EntryInputData(
                departmentId: (int) $department,
                label: is_string($label) ? $label : null,
            );
        }

        return new self($eventId, $entries);
    }
}
