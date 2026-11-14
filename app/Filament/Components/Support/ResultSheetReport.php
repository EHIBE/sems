<?php

declare(strict_types=1);

namespace App\Filament\Components\Support;

use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Verification\DTOs\DecisionData;
use App\Features\Verification\DTOs\ReviewDetailData;
use App\Features\Verification\DTOs\ReviewEntryLineData;
use App\Features\Verification\Models\Queries\ReviewDetail;
use App\Features\Verification\Support\Labels;
use App\Features\Verification\Support\ScoreText;

final class ResultSheetReport
{
    private const array COLUMNS = ['Rank', 'Entry', 'Score', 'Change'];

    public static function data(int $versionId, ReportFormat $format): ExportReportData
    {
        $detail = resolve(ReviewDetail::class)->for($versionId);

        abort_unless($detail instanceof ReviewDetailData, 404);

        $version = $detail->version;
        $rows = array_map(self::row(...), $detail->entries);

        return new ExportReportData(
            kind: ReportKind::ResultSheet,
            format: $format,
            columns: self::COLUMNS,
            rows: $rows,
            rowCount: count($rows),
            filters: ['Category: '.$detail->event->categoryName],
            isProjected: ! $version->state->isOfficial(),
            subject: $detail->event->name.': '.$detail->scopeLabel.' (version '.$version->versionNumber.', '.$version->state->label().($version->corrected ? ', corrected' : '').')',
            notes: array_map(static fn (DecisionData $decision): string => self::stamp($decision, $detail), $detail->decisions),
            sourceEditionId: $detail->event->editionId,
        );
    }

    /**
     * @return list<int|string|null>
     */
    private static function row(ReviewEntryLineData $line): array
    {
        return [
            $line->status->isCompeting() ? $line->rank : Labels::entryStatus($line->status),
            $line->label,
            $line->rawScoreThousandths === null ? null : ScoreText::fromThousandths($line->rawScoreThousandths),
            $line->change,
        ];
    }

    private static function stamp(DecisionData $decision, ReviewDetailData $detail): string
    {
        $who = $decision->decidedBy === null ? 'System' : ($detail->actorNames[$decision->decidedBy] ?? 'User #'.$decision->decidedBy);
        $stamp = DisplayTimezone::format($decision->createdAt).' ('.DisplayTimezone::name().'): '.Labels::decision($decision->decision).' by '.$who;

        return $decision->reason === null ? $stamp : $stamp.'. '.$decision->reason;
    }
}
