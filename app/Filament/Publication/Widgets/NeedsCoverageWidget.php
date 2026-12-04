<?php

declare(strict_types=1);

namespace App\Filament\Publication\Widgets;

use App\Features\Coverage\Contracts\CoverageBoard;
use App\Features\Coverage\DTOs\RoundCoverageData;
use App\Features\Scoring\Models\Round;
use App\Filament\Components\Queries\CurrentEditionEvents;
use App\Filament\Components\Support\DisplayTimezone;
use App\Filament\Components\Widgets\ReadingRowsWidget;
use App\Filament\Publication\Pages\CoveragePage;
use Filament\Support\Icons\Heroicon;

/**
 * @phpstan-import-type ReadingRow from ReadingRowsWidget
 */
final class NeedsCoverageWidget extends ReadingRowsWidget
{
    private const int LIMIT = 10;

    protected static ?int $sort = 5;

    public static function canView(): bool
    {
        return CoveragePage::canAccess();
    }

    protected function heading(): string
    {
        return 'Needs coverage';
    }

    protected function description(): string
    {
        return "Today's rounds without a writer or a photojournalist.";
    }

    /**
     * @return list<ReadingRow>
     */
    protected function rows(): array
    {
        [$start, $end] = $this->today();
        $names = resolve(CurrentEditionEvents::class);

        $rounds = Round::query()
            ->whereIn('event_id', $names->ids())
            ->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();

        $board = resolve(CoverageBoard::class)->forRounds(array_values($rounds->map(static fn (Round $round): int => $round->id)->all()));
        $url = CoveragePage::getUrl();
        $rows = [];
        $open = 0;

        foreach ($rounds as $round) {
            $coverage = $board[$round->id];

            if ($coverage->isCovered()) {
                continue;
            }

            $open++;

            if (count($rows) < self::LIMIT) {
                $rows[] = [...$this->row($round->name, 0, $names->name($round->event_id).': '.$this->missing($coverage), Heroicon::OutlinedExclamationTriangle, 'warning'), 'value' => $round->starts_at?->setTimezone(DisplayTimezone::name())->format('g:i A') ?? '', 'url' => $url, 'tone' => 'warning'];
            }
        }

        if ($open === 0) {
            return [$this->row('Rounds needing coverage', 0, 'Every round today has a writer and a photojournalist', Heroicon::OutlinedCheckCircle)];
        }

        return $rows;
    }

    private function missing(RoundCoverageData $coverage): string
    {
        $missing = [];

        if ($coverage->writers === []) {
            $missing[] = 'no writer';
        }

        if ($coverage->photojournalists === []) {
            $missing[] = 'no photojournalist';
        }

        return ucfirst(implode(' and ', $missing));
    }
}
