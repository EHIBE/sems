<?php

declare(strict_types=1);

namespace App\Filament\Publication\Widgets;

use App\Features\Coverage\Contracts\CoverageBoard;
use App\Features\Coverage\Enums\EditorialStatus;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use App\Filament\Components\Queries\LatestVersionPerScope;
use App\Filament\Components\Queries\ResultListingContext;
use App\Filament\Components\Widgets\ReadingRowsWidget;
use App\Filament\Publication\Pages\CoveragePage;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;

/**
 * @phpstan-import-type ReadingRow from ReadingRowsWidget
 */
final class ReadyForPubmatWidget extends ReadingRowsWidget
{
    private const int LIMIT = 10;

    protected static ?int $sort = 7;

    public static function canView(): bool
    {
        return CoveragePage::canAccess();
    }

    protected function heading(): string
    {
        return 'Ready for a pubmat';
    }

    protected function description(): string
    {
        return 'Rounds with an approved result and no pubmat yet. Click a row to copy its summary.';
    }

    /**
     * @return list<ReadingRow>
     */
    protected function rows(): array
    {
        $context = resolve(ResultListingContext::class);

        $versions = LatestVersionPerScope::apply(ResultVersion::query()->whereIn('event_id', $context->eventIds())->whereNotNull('round_id'))
            ->whereIn('state', VersionState::officialValues())
            ->with('entries')
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->get();

        $board = resolve(CoverageBoard::class)->forRounds(array_values($versions->map(static fn (ResultVersion $version): int => (int) $version->round_id)->all()));
        $rows = [];

        foreach ($versions as $version) {
            if ($board[(int) $version->round_id]->status !== EditorialStatus::Pending) {
                continue;
            }

            if (count($rows) === self::LIMIT) {
                break;
            }

            $summary = ResultVersion::summary($version, $context);
            $row = $this->row($context->scopeLabel($version->event_id, $version->round_id), 0, $summary === '' ? $context->eventName($version->event_id) : $summary, Heroicon::OutlinedPhoto, 'success');
            $row['value'] = 'Copy';
            $row['tone'] = 'success';
            $row['attributes'] = ['x-data' => '{}', 'x-on:click' => 'window.navigator.clipboard.writeText('.Js::from($summary).')', 'class' => 'cursor-pointer', 'title' => 'Click to copy the summary'];
            $rows[] = $row;
        }

        if ($rows === []) {
            return [$this->row('Ready for a pubmat', 0, 'No approved round is waiting for a pubmat', Heroicon::OutlinedCheckCircle)];
        }

        return $rows;
    }
}
