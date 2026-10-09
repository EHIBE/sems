<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

use App\Features\Events\DTOs\PointsRowData;
use App\Features\Events\Exceptions\InvalidPointsTableException;
use App\Features\Events\Models\PointsTableRow;
use App\Shared\Support\Clock;

final readonly class PointsTableWriter
{
    public const int MAX_RANKS = 100;

    public function __construct(private Clock $clock) {}

    /**
     * @param  array<int, PointsRowData>  $rows
     * @return array<int, int>
     */
    public function normalize(array $rows): array
    {
        if (count($rows) > self::MAX_RANKS) {
            throw InvalidPointsTableException::tooManyRanks();
        }

        $tenthsByRank = [];

        foreach ($rows as $row) {
            if (isset($tenthsByRank[$row->rank])) {
                throw InvalidPointsTableException::duplicateRank();
            }

            if ($row->tenths < 0) {
                throw InvalidPointsTableException::negative();
            }

            if ($row->tenths > PointsFormat::MAX_TENTHS) {
                throw InvalidPointsTableException::tooLarge();
            }

            $tenthsByRank[$row->rank] = $row->tenths;
        }

        ksort($tenthsByRank);

        if ($tenthsByRank !== [] && array_keys($tenthsByRank) !== range(1, count($tenthsByRank))) {
            throw InvalidPointsTableException::ranksNotContiguous();
        }

        $previous = null;

        foreach ($tenthsByRank as $tenths) {
            if ($previous !== null && $tenths > $previous) {
                throw InvalidPointsTableException::pointsIncrease();
            }

            $previous = $tenths;
        }

        return $tenthsByRank;
    }

    /**
     * @return array<int, int>
     */
    public function current(int $eventId): array
    {
        $tenthsByRank = [];

        $rows = PointsTableRow::query()
            ->where('event_id', $eventId)
            ->orderBy('rank')
            ->get(['id', 'event_id', 'rank', 'points']);

        foreach ($rows as $row) {
            $tenthsByRank[$row->rank] = $row->tenths();
        }

        return $tenthsByRank;
    }

    /**
     * @param  array<int, int>  $tenthsByRank
     */
    public function replace(int $eventId, array $tenthsByRank): void
    {
        PointsTableRow::query()->where('event_id', $eventId)->delete();

        if ($tenthsByRank === []) {
            return;
        }

        $now = $this->clock->now();
        $rows = [];

        foreach ($tenthsByRank as $rank => $tenths) {
            $rows[] = [
                'event_id' => $eventId,
                'rank' => $rank,
                'points' => PointsFormat::toDecimal($tenths),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        PointsTableRow::query()->insert($rows);
    }

    /**
     * @param  array<int, int>  $tenthsByRank
     * @return array<int, string>
     */
    public function describe(array $tenthsByRank): array
    {
        return array_map(PointsFormat::toDecimal(...), $tenthsByRank);
    }
}
