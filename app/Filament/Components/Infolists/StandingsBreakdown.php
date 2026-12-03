<?php

declare(strict_types=1);

namespace App\Filament\Components\Infolists;

use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\CategoryScoreData;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\Support\PercentText;
use App\Features\Standings\Support\PointsText;
use App\Filament\Components\Labels\StandingsLabels;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

final class StandingsBreakdown
{
    /**
     * @return array<int, Section|Text>
     */
    public static function components(?StandingRowData $row): array
    {
        if (! $row instanceof StandingRowData || ($row->lines === [] && $row->additionsByDay === [] && $row->categoryDeductionsByDay === [])) {
            return [Text::make('No counted results for this team yet.')];
        }

        $components = [self::summary($row)];

        if ($row->categoryScores !== []) {
            $components[] = self::categories($row->categoryScores);
        }

        if ($row->lines !== []) {
            $components[] = self::events($row->lines);
        }

        if ($row->additionsByDay !== []) {
            $components[] = self::byDay('Additions', 'Added to the total only', Heroicon::OutlinedPlusCircle, '+', 'success', $row->additionsByDay);
        }

        if ($row->categoryDeductionsByDay !== []) {
            $components[] = self::byDay('Category deductions', 'Taken from a category total and the team total only', Heroicon::OutlinedMinusCircle, '-', 'danger', $row->categoryDeductionsByDay);
        }

        return $components;
    }

    private static function summary(StandingRowData $row): Section
    {
        $isPercentage = $row->scoreHundredths !== null;

        return Section::make('Summary')
            ->icon(Heroicon::OutlinedTrophy)
            ->columns(['default' => 2, 'md' => 4])
            ->schema([
                TextEntry::make('team')
                    ->label('Team')
                    ->state($row->teamCode.' '.$row->squadName)
                    ->weight(FontWeight::SemiBold),
                TextEntry::make('rank')
                    ->label('Rank')
                    ->state($row->rank)
                    ->badge()
                    ->icon($row->rank === 1 ? Heroicon::OutlinedTrophy : null)
                    ->color($row->rank === 1 ? 'success' : 'gray'),
                TextEntry::make('overall')
                    ->label('Overall score')
                    ->state(StandingsLabels::score($row))
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold)
                    ->visible($isPercentage),
                TextEntry::make('total')
                    ->label('Total points')
                    ->state(PointsText::fromTenths($row->totalPointsTenths).' points')
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold),
            ]);
    }

    /**
     * @param  array<int, CategoryScoreData>  $scores
     */
    private static function categories(array $scores): Section
    {
        $items = array_map(static fn (CategoryScoreData $score): array => [
            'category' => $score->categoryName,
            'weight' => PercentText::fromHundredths($score->weightHundredths).' %',
            'points' => PointsText::fromTenths($score->pointsTenths),
            'score' => PercentText::fromHundredths($score->scoreHundredths).' %',
            'adds' => '+'.PercentText::fromHundredths($score->contributionHundredths).' %',
        ], $scores);

        return Section::make('By category')
            ->icon(Heroicon::OutlinedChartPie)
            ->schema([
                RepeatableEntry::make('categories')
                    ->hiddenLabel()
                    ->state($items)
                    ->table([
                        TableColumn::make('Category'),
                        TableColumn::make('Weight'),
                        TableColumn::make('Points'),
                        TableColumn::make('Category score'),
                        TableColumn::make('Adds'),
                    ])
                    ->schema([
                        TextEntry::make('category')->hiddenLabel()->weight(FontWeight::SemiBold),
                        TextEntry::make('weight')->hiddenLabel(),
                        TextEntry::make('points')->hiddenLabel(),
                        TextEntry::make('score')->hiddenLabel(),
                        TextEntry::make('adds')->hiddenLabel()->badge()->color('success'),
                    ]),
            ]);
    }

    /**
     * @param  array<int, EventPointsLineData>  $lines
     */
    private static function events(array $lines): Section
    {
        $hasDeduction = array_any($lines, static fn (EventPointsLineData $line): bool => $line->deductedTenths !== 0);

        $items = array_map(static fn (EventPointsLineData $line): array => [
            'event' => $line->eventName,
            'result' => $line->displayedRank === null ? StandingsLabels::status($line->status) : 'Rank '.$line->displayedRank,
            'medal' => $line->medal instanceof Medal ? ucfirst(StandingsLabels::medal($line->medal)) : null,
            'points' => PointsText::fromTenths($line->pointsTenths),
            'less' => $line->deductedTenths === 0 ? null : '-'.PointsText::fromTenths($line->deductedTenths),
            'counted' => PointsText::fromTenths($line->adjustedTenths()),
        ], $lines);

        $columns = [
            TableColumn::make('Event'),
            TableColumn::make('Result'),
            TableColumn::make('Medal'),
            TableColumn::make('Points'),
        ];
        $entries = [
            TextEntry::make('event')->hiddenLabel()->weight(FontWeight::SemiBold),
            TextEntry::make('result')
                ->hiddenLabel()
                ->badge()
                ->color(static fn (?string $state): string => match (true) {
                    $state === 'Rank 1' => 'success',
                    is_string($state) && str_starts_with($state, 'Rank ') => 'gray',
                    $state === 'Competed' => 'gray',
                    default => 'danger',
                }),
            TextEntry::make('medal')
                ->hiddenLabel()
                ->badge()
                ->placeholder('-')
                ->icon(static fn (?string $state): ?Heroicon => $state === null ? null : Heroicon::OutlinedStar)
                ->color(static fn (?string $state): string => match ($state) {
                    'Gold' => 'warning',
                    'Bronze' => 'danger',
                    default => 'gray',
                }),
            TextEntry::make('points')->hiddenLabel(),
        ];

        if ($hasDeduction) {
            $columns[] = TableColumn::make('Deducted');
            $columns[] = TableColumn::make('Counted');
            $entries[] = TextEntry::make('less')->hiddenLabel()->placeholder('-')->color('danger');
            $entries[] = TextEntry::make('counted')->hiddenLabel()->weight(FontWeight::Bold);
        }

        return Section::make('By event')
            ->icon(Heroicon::OutlinedListBullet)
            ->schema([
                RepeatableEntry::make('events')
                    ->hiddenLabel()
                    ->state($items)
                    ->table($columns)
                    ->schema($entries),
            ]);
    }

    /**
     * @param  array<string, int>  $tenthsByDay
     */
    private static function byDay(string $heading, string $description, Heroicon $icon, string $sign, string $color, array $tenthsByDay): Section
    {
        $items = [];

        foreach ($tenthsByDay as $day => $tenths) {
            $items[] = ['day' => $day, 'points' => $sign.PointsText::fromTenths($tenths)];
        }

        return Section::make($heading)
            ->description($description)
            ->icon($icon)
            ->schema([
                RepeatableEntry::make(Str::snake($heading))
                    ->hiddenLabel()
                    ->state($items)
                    ->table([TableColumn::make('Day'), TableColumn::make('Points')])
                    ->schema([
                        TextEntry::make('day')->hiddenLabel()->weight(FontWeight::SemiBold),
                        TextEntry::make('points')->hiddenLabel()->badge()->color($color),
                    ]),
            ]);
    }
}
