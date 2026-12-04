<?php

declare(strict_types=1);

namespace App\Filament\Components\Support;

use App\Features\Events\DTOs\EntryData;
use App\Features\Judging\DTOs\JudgeBreakdownData;
use App\Features\Judging\DTOs\JudgeColumnData;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use Illuminate\Support\Number;

final class ScoreSheetReport
{
    public const string ALL_JUDGES = 'all';

    private const string MISSING = '-';

    private const string NOTE = 'Each total is out of 100. A missing score is printed as a dash and is never counted as zero.';

    /**
     * @return array<int|string, string> Every active judge by handle keyed by assignment id, after the consolidated sheet
     */
    public static function judgeOptions(JudgeBreakdownData $breakdown): array
    {
        $options = [self::ALL_JUDGES => 'All judges (consolidated)'];

        foreach ($breakdown->judges as $judge) {
            $options[(string) $judge->assignmentId] = $judge->handle;
        }

        return $options;
    }

    public static function data(JudgeBreakdownData $breakdown, string $subject, string $judge): ExportReportData
    {
        $chosen = array_find($breakdown->judges, static fn (JudgeColumnData $column): bool => (string) $column->assignmentId === $judge);

        return $chosen instanceof JudgeColumnData ? self::oneJudge($breakdown, $subject, $chosen) : self::allJudges($breakdown, $subject);
    }

    private static function oneJudge(JudgeBreakdownData $breakdown, string $subject, JudgeColumnData $judge): ExportReportData
    {
        $columns = ['Entry', 'Candidate'];

        foreach ($breakdown->criteria as $criterion) {
            $columns[] = $criterion->name.' ('.FixedPoint::toText($criterion->weightHundredths, FixedPoint::HUNDREDTHS).'%)';
        }

        $rows = array_map(static function (EntryData $entry) use ($breakdown, $judge): array {
            $row = [$entry->teamCode, $entry->label ?? $entry->squadName];

            foreach ($breakdown->criteria as $criterion) {
                $value = $breakdown->score($judge->assignmentId, $entry->id, $criterion->id);
                $row[] = $value === null ? self::MISSING : FixedPoint::toText($value, FixedPoint::THOUSANDTHS);
            }

            $row[] = self::total($breakdown, $judge->assignmentId, $entry->id);
            $row[] = self::place($breakdown->rank($judge->assignmentId, $entry->id));

            return $row;
        }, $breakdown->entries);

        return new ExportReportData(
            kind: ReportKind::ScoreSheet,
            format: ReportFormat::Pdf,
            columns: [...$columns, 'Total', 'Place'],
            rows: $rows,
            rowCount: count($rows),
            filters: ['Judge: '.$judge->handle],
            subject: $subject,
            notes: [$judge->handle.' · '.$judge->statusText, self::NOTE],
            signatures: [self::signature($judge)],
        );
    }

    private static function allJudges(JudgeBreakdownData $breakdown, string $subject): ExportReportData
    {
        $rows = array_map(static function (EntryData $entry) use ($breakdown): array {
            $row = [$entry->teamCode, $entry->label ?? $entry->squadName];

            foreach ($breakdown->judges as $judge) {
                $row[] = self::total($breakdown, $judge->assignmentId, $entry->id);
            }

            return $row;
        }, $breakdown->entries);

        return new ExportReportData(
            kind: ReportKind::ScoreSheet,
            format: ReportFormat::Pdf,
            columns: ['Entry', 'Candidate', ...array_map(static fn (JudgeColumnData $judge): string => $judge->handle, $breakdown->judges)],
            rows: $rows,
            rowCount: count($rows),
            filters: ['All judges (consolidated)'],
            subject: $subject,
            notes: [...array_map(static fn (JudgeColumnData $judge): string => $judge->handle.' · '.$judge->statusText, $breakdown->judges), self::NOTE],
            signatures: array_map(self::signature(...), $breakdown->judges),
        );
    }

    private static function total(JudgeBreakdownData $breakdown, int $assignmentId, int $entryId): string
    {
        $total = $breakdown->total($assignmentId, $entryId);

        return $total === null ? self::MISSING : FixedPoint::toText($total, FixedPoint::HUNDREDTHS);
    }

    private static function place(?int $rank): string
    {
        $ordinal = $rank === null ? false : Number::ordinal($rank);

        return is_string($ordinal) ? $ordinal : self::MISSING;
    }

    /**
     * @return array{name: string, affiliation: string|null}
     */
    private static function signature(JudgeColumnData $judge): array
    {
        return ['name' => $judge->name, 'affiliation' => $judge->affiliation];
    }
}
