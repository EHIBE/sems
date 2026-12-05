<?php

declare(strict_types=1);

namespace App\Filament\Components\Support;

use App\Features\Events\DTOs\EntryData;
use App\Features\Judging\DTOs\JudgeBreakdownData;
use App\Features\Judging\DTOs\JudgeColumnData;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\DTOs\ReportSection;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use Illuminate\Support\Number;

final class ScoreSheetReport
{
    public const string ALL_JUDGES = 'all';

    private const string MISSING = '-';

    private const int WEIGHT_SCALE = 10000;

    private const string DROPPED_NOTE = '* Dropped by the trimmed mean: the highest and the lowest total of an entry do not count.';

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

    /**
     * @param  list<array{name: string, weightHundredths: int, breakdown: JudgeBreakdownData}>  $segments  Every segment of the pageant, in order
     */
    public static function pageant(string $subject, string $handle, array $segments): ExportReportData
    {
        $sections = [];
        $totals = [];
        $candidates = [];
        $judge = null;

        foreach ($segments as $index => $segment) {
            $found = array_find($segment['breakdown']->judges, static fn (JudgeColumnData $column): bool => $column->handle === $handle);
            $judge ??= $found;
            $assignmentId = $found instanceof JudgeColumnData ? $found->assignmentId : 0;
            $percent = FixedPoint::toText($segment['weightHundredths'], FixedPoint::HUNDREDTHS);
            $sections[] = new ReportSection($segment['name'].' ('.$percent.'%)', self::sheetColumns($segment['breakdown']), self::sheetRows($segment['breakdown'], $assignmentId));

            foreach ($segment['breakdown']->entries as $entry) {
                $candidates[$entry->teamId] ??= [$entry->teamCode, $entry->label ?? $entry->squadName];
                $totals[$entry->teamId][$index] = $segment['breakdown']->total($assignmentId, $entry->id);
            }
        }

        $weights = array_map(static fn (array $segment): int => $segment['weightHundredths'], $segments);
        $rows = [];

        foreach ($candidates as $teamId => $candidate) {
            $row = $candidate;
            $own = [];

            foreach (array_keys($segments) as $index) {
                $own[] = $totals[$teamId][$index] ?? null;
                $row[] = self::text($own[$index]);
            }

            $row[] = self::text(self::weightedFinal($own, $weights));
            $rows[] = $row;
        }

        return new ExportReportData(
            kind: ReportKind::ScoreSheet,
            format: ReportFormat::Pdf,
            columns: ['Entry', 'Candidate', ...array_map(static fn (array $segment): string => $segment['name'], $segments), 'Weighted final'],
            rows: $rows,
            rowCount: count($rows),
            filters: ['Judge: '.$handle, 'All segments'],
            subject: $subject,
            notes: [self::NOTE, 'Each segment total is multiplied by the weight of its segment. The weighted final is their sum, and a dash in any segment gives a dash.'],
            signatures: $judge instanceof JudgeColumnData ? [self::signature($judge)] : [],
            sections: $sections,
        );
    }

    /**
     * @param  list<int|null>  $totals  Hundredths out of 100 per segment, null for a missing total
     * @param  list<int>  $weights  Hundredths of a percent per segment, totalling 10000
     * @return int|null Hundredths out of 100, rounded half up, null while a segment total is missing
     */
    public static function weightedFinal(array $totals, array $weights): ?int
    {
        if ($totals === []) {
            return null;
        }

        $sum = 0;

        foreach ($totals as $index => $total) {
            if ($total === null) {
                return null;
            }

            $sum += $total * ($weights[$index] ?? 0);
        }

        return intdiv(2 * $sum + self::WEIGHT_SCALE, 2 * self::WEIGHT_SCALE);
    }

    private static function text(?int $hundredths): string
    {
        return $hundredths === null ? self::MISSING : FixedPoint::toText($hundredths, FixedPoint::HUNDREDTHS);
    }

    /**
     * @return list<string>
     */
    private static function sheetColumns(JudgeBreakdownData $breakdown): array
    {
        $columns = ['Entry', 'Candidate'];

        foreach ($breakdown->criteria as $criterion) {
            $columns[] = $criterion->name.' ('.FixedPoint::toText($criterion->weightHundredths, FixedPoint::HUNDREDTHS).'%)';
        }

        return [...$columns, 'Total', 'Place'];
    }

    /**
     * @return list<list<string>>
     */
    private static function sheetRows(JudgeBreakdownData $breakdown, int $assignmentId): array
    {
        return array_map(static function (EntryData $entry) use ($breakdown, $assignmentId): array {
            $row = [$entry->teamCode, $entry->label ?? $entry->squadName];

            foreach ($breakdown->criteria as $criterion) {
                $value = $breakdown->score($assignmentId, $entry->id, $criterion->id);
                $row[] = $value === null ? self::MISSING : FixedPoint::toText($value, FixedPoint::THOUSANDTHS);
            }

            $row[] = self::total($breakdown, $assignmentId, $entry->id);
            $row[] = self::place($breakdown->rank($assignmentId, $entry->id));

            return $row;
        }, $breakdown->entries);
    }

    private static function oneJudge(JudgeBreakdownData $breakdown, string $subject, JudgeColumnData $judge): ExportReportData
    {
        $rows = self::sheetRows($breakdown, $judge->assignmentId);

        return new ExportReportData(
            kind: ReportKind::ScoreSheet,
            format: ReportFormat::Pdf,
            columns: self::sheetColumns($breakdown),
            rows: $rows,
            rowCount: count($rows),
            filters: ['Judge: '.$judge->handle],
            subject: $subject,
            notes: [$judge->handle.' · '.$judge->statusText, self::NOTE, ...($breakdown->dropped === [] ? [] : [self::DROPPED_NOTE])],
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
            notes: [...array_map(static fn (JudgeColumnData $judge): string => $judge->handle.' · '.$judge->statusText, $breakdown->judges), self::NOTE, ...($breakdown->dropped === [] ? [] : [self::DROPPED_NOTE])],
            signatures: array_map(self::signature(...), $breakdown->judges),
        );
    }

    private static function total(JudgeBreakdownData $breakdown, int $assignmentId, int $entryId): string
    {
        $total = $breakdown->total($assignmentId, $entryId);

        if ($total === null) {
            return self::MISSING;
        }

        return FixedPoint::toText($total, FixedPoint::HUNDREDTHS).($breakdown->isDropped($assignmentId, $entryId) ? '*' : '');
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
