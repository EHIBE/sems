<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use App\Features\Events\Exceptions\InvalidPointsTableException;
use App\Features\Events\Support\PointsFormat;
use Illuminate\Support\Arr;

final readonly class SavePointsTableData
{
    /**
     * @param  array<int, PointsRowData>  $rows
     */
    public function __construct(
        public int $eventId,
        public array $rows,
    ) {}

    /**
     * @param  array<array-key, mixed>  $rows
     */
    public static function fromForm(int $eventId, array $rows): self
    {
        $parsed = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            /** @var array<string, mixed> $row */
            $rank = Arr::get($row, 'rank');
            $points = Arr::get($row, 'points');

            if (! is_int($rank) && (! is_string($rank) || ! ctype_digit($rank))) {
                throw InvalidPointsTableException::ranksNotContiguous();
            }

            if (! is_int($points) && ! is_float($points) && ! is_string($points)) {
                throw InvalidPointsTableException::unreadable();
            }

            $tenths = PointsFormat::parse($points);

            if ($tenths === null) {
                throw InvalidPointsTableException::unreadable();
            }

            $parsed[] = new PointsRowData((int) $rank, $tenths);
        }

        return new self($eventId, $parsed);
    }
}
