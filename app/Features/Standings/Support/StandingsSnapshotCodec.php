<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\CategoryScoreData;
use App\Features\Standings\DTOs\ComputeStandingsResult;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Exceptions\CorruptSnapshotException;
use App\Features\Standings\Models\StandingSnapshot;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

final readonly class StandingsSnapshotCodec
{
    public const int SCHEMA_VERSION = 3;

    private const int FIRST_SCHEMA_VERSION = 1;

    private const int FIRST_SCORED_SCHEMA_VERSION = 2;

    private const array LEGACY_KEYS = [
        'team_id' => 'department_id',
        'team_code' => 'department_code',
        'team_name' => 'department_name',
        'squad_name' => 'team_name',
    ];

    /**
     * @return array<string, mixed>
     */
    public function encode(ComputeStandingsResult $result): array
    {
        return [
            'schema_version' => self::SCHEMA_VERSION,
            'scoring_method' => $result->method->value,
            'rows' => array_map($this->encodeRow(...), $result->rows),
            'events' => array_map($this->encodeEvent(...), $result->events),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    public function decode(array $payload): ComputeStandingsResult
    {
        $reader = new SnapshotReader($payload, 'snapshot');
        $version = $reader->int('schema_version');

        if ($version < self::FIRST_SCHEMA_VERSION || $version > self::SCHEMA_VERSION) {
            throw CorruptSnapshotException::unsupportedVersion($version);
        }

        $scored = $version >= self::FIRST_SCORED_SCHEMA_VERSION;
        $legacy = $version < self::SCHEMA_VERSION;

        return new ComputeStandingsResult(
            rows: array_map(fn (SnapshotReader $row): StandingRowData => $this->decodeRow($row, $scored, $legacy), $reader->items('rows')),
            events: array_map(fn (SnapshotReader $event): StandingEventData => $this->decodeEvent($event, $legacy), $reader->items('events')),
            method: $scored ? $reader->enum('scoring_method', OverallScoringMethod::class) : OverallScoringMethod::Accumulated,
        );
    }

    public function data(StandingSnapshot $snapshot): StandingsData
    {
        $stored = $this->decode($snapshot->rows);

        return new StandingsData(
            editionId: $snapshot->edition_id,
            view: $snapshot->view,
            computedAt: $snapshot->computed_at,
            inputsHash: $snapshot->inputs_hash,
            rows: $stored->rows,
            events: $stored->events,
            method: $stored->method,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function encodeRow(StandingRowData $row): array
    {
        return [
            'team_id' => $row->teamId,
            'team_code' => $row->teamCode,
            'team_name' => $row->teamName,
            'squad_name' => $row->squadName,
            'color_fill' => $row->colorFill,
            'color_text' => $row->colorText,
            'color_outline' => $row->colorOutline,
            'rank' => $row->rank,
            'total_points_tenths' => $row->totalPointsTenths,
            'gold' => $row->gold,
            'silver' => $row->silver,
            'bronze' => $row->bronze,
            'events_counted' => $row->eventsCounted,
            'forfeit_count' => $row->forfeitCount,
            'tied' => $row->tied,
            'lines' => array_map($this->encodeLine(...), $row->lines),
            'score_hundredths' => $row->scoreHundredths,
            'category_scores' => array_map($this->encodeCategoryScore(...), $row->categoryScores),
            'additions_tenths' => $row->additionsTenths,
            'additions_by_day' => $this->encodeByDay($row->additionsByDay),
            ...($row->categoryDeductionsByDay === [] ? [] : ['category_deductions_by_day' => $this->encodeByDay($row->categoryDeductionsByDay)]),
            ...($row->categoryDeductions === [] ? [] : ['category_deductions' => $this->encodeByCategory($row->categoryDeductions)]),
        ];
    }

    /**
     * @param  array<int, int>  $byCategory
     * @return list<array{category_id: int, points_tenths: int}>
     */
    private function encodeByCategory(array $byCategory): array
    {
        return array_map(
            static fn (int $categoryId, int $tenths): array => ['category_id' => $categoryId, 'points_tenths' => $tenths],
            array_keys($byCategory),
            array_values($byCategory),
        );
    }

    /**
     * @param  array<string, int>  $byDay
     * @return list<array{day: string, points_tenths: int}>
     */
    private function encodeByDay(array $byDay): array
    {
        return array_map(
            static fn (string $day, int $tenths): array => ['day' => $day, 'points_tenths' => $tenths],
            array_map(strval(...), array_keys($byDay)),
            array_values($byDay),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function encodeCategoryScore(CategoryScoreData $score): array
    {
        return [
            'category_id' => $score->categoryId,
            'category_name' => $score->categoryName,
            'weight_hundredths' => $score->weightHundredths,
            'points_tenths' => $score->pointsTenths,
            'score_hundredths' => $score->scoreHundredths,
            'contribution_hundredths' => $score->contributionHundredths,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function encodeLine(EventPointsLineData $line): array
    {
        return [
            'event_id' => $line->eventId,
            'category_id' => $line->categoryId,
            'event_name' => $line->eventName,
            'status' => $line->status->value,
            'displayed_rank' => $line->displayedRank,
            'points_tenths' => $line->pointsTenths,
            'medal' => $line->medal?->value,
            'deducted_tenths' => $line->deductedTenths,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function encodeEvent(StandingEventData $event): array
    {
        return [
            'event_id' => $event->eventId,
            'event_name' => $event->eventName,
            'category_name' => $event->categoryName,
            'version_id' => $event->versionId,
            'version_number' => $event->versionNumber,
            'corrected' => $event->corrected,
            'released_at' => $event->releasedAt?->utc()->toIso8601String(),
            'ranks' => array_map($this->encodeRank(...), $event->ranks),
            'previous_ranks' => array_map($this->encodeRank(...), $event->previousRanks),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function encodeRank(EventRankData $rank): array
    {
        return [
            'team_id' => $rank->teamId,
            'team_code' => $rank->teamCode,
            'rank' => $rank->rank,
        ];
    }

    private function decodeRow(SnapshotReader $row, bool $scored, bool $legacy): StandingRowData
    {
        return new StandingRowData(
            teamId: $row->int($this->key('team_id', $legacy)),
            teamCode: $row->string($this->key('team_code', $legacy)),
            teamName: $row->string($this->key('team_name', $legacy)),
            squadName: $row->string($this->key('squad_name', $legacy)),
            colorFill: $row->nullableString('color_fill'),
            colorText: $row->nullableString('color_text'),
            colorOutline: $row->nullableString('color_outline'),
            rank: $row->int('rank'),
            totalPointsTenths: $row->int('total_points_tenths'),
            gold: $row->int('gold'),
            silver: $row->int('silver'),
            bronze: $row->int('bronze'),
            eventsCounted: $row->int('events_counted'),
            forfeitCount: $row->int('forfeit_count'),
            tied: $row->bool('tied'),
            lines: array_map($this->decodeLine(...), $row->items('lines')),
            scoreHundredths: $scored ? $row->nullableInt('score_hundredths') : null,
            categoryScores: $scored ? array_map($this->decodeCategoryScore(...), $row->items('category_scores')) : [],
            additionsTenths: $row->intOr('additions_tenths', 0),
            additionsByDay: $this->decodeByDay($row, 'additions_by_day'),
            categoryDeductionsByDay: $this->decodeByDay($row, 'category_deductions_by_day'),
            categoryDeductions: $this->decodeByCategory($row),
        );
    }

    /**
     * @return array<int, int>
     */
    private function decodeByCategory(SnapshotReader $row): array
    {
        $byCategory = [];

        foreach ($row->itemsOr('category_deductions') as $deduction) {
            $byCategory[$deduction->int('category_id')] = $deduction->int('points_tenths');
        }

        return $byCategory;
    }

    /**
     * @return array<string, int>
     */
    private function decodeByDay(SnapshotReader $row, string $key): array
    {
        $byDay = [];

        foreach ($row->itemsOr($key) as $day) {
            $byDay[$day->string('day')] = $day->int('points_tenths');
        }

        return $byDay;
    }

    private function decodeCategoryScore(SnapshotReader $score): CategoryScoreData
    {
        return new CategoryScoreData(
            categoryId: $score->int('category_id'),
            categoryName: $score->string('category_name'),
            weightHundredths: $score->int('weight_hundredths'),
            pointsTenths: $score->int('points_tenths'),
            scoreHundredths: $score->int('score_hundredths'),
            contributionHundredths: $score->int('contribution_hundredths'),
        );
    }

    private function decodeLine(SnapshotReader $line): EventPointsLineData
    {
        return new EventPointsLineData(
            eventId: $line->int('event_id'),
            categoryId: $line->int('category_id'),
            eventName: $line->string('event_name'),
            status: $line->enum('status', EntryStatus::class),
            displayedRank: $line->nullableInt('displayed_rank'),
            pointsTenths: $line->int('points_tenths'),
            medal: $line->nullableEnum('medal', Medal::class),
            deductedTenths: $line->intOr('deducted_tenths', 0),
        );
    }

    private function decodeEvent(SnapshotReader $event, bool $legacy): StandingEventData
    {
        return new StandingEventData(
            eventId: $event->int('event_id'),
            eventName: $event->string('event_name'),
            categoryName: $event->string('category_name'),
            versionId: $event->int('version_id'),
            versionNumber: $event->int('version_number'),
            corrected: $event->bool('corrected'),
            releasedAt: $this->moment($event->nullableString('released_at')),
            ranks: array_map(fn (SnapshotReader $rank): EventRankData => $this->decodeRank($rank, $legacy), $event->items('ranks')),
            previousRanks: array_map(fn (SnapshotReader $rank): EventRankData => $this->decodeRank($rank, $legacy), $event->items('previous_ranks')),
        );
    }

    private function decodeRank(SnapshotReader $rank, bool $legacy): EventRankData
    {
        return new EventRankData(
            teamId: $rank->int($this->key('team_id', $legacy)),
            teamCode: $rank->string($this->key('team_code', $legacy)),
            rank: $rank->int('rank'),
        );
    }

    private function key(string $name, bool $legacy): string
    {
        return $legacy ? self::LEGACY_KEYS[$name] : $name;
    }

    private function moment(?string $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (InvalidFormatException) {
            throw CorruptSnapshotException::missing('events.released_at');
        }
    }
}
