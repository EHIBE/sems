<?php

declare(strict_types=1);

namespace App\Filament\Components\Infolists;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\Models\Event;
use App\Features\Events\Support\SegmentRules;
use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\DTOs\PageantScoresData;
use App\Features\Verification\DTOs\PageantSegmentStateData;
use App\Features\Verification\Support\PageantScores;
use App\Features\Verification\Support\ScoreText;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

final class PageantBreakdown
{
    public static function section(): Section
    {
        return Section::make('Pageant ranking')
            ->description('Built from the approved segment results only. Each segment adds its weighted points to the total.')
            ->icon(Heroicon::OutlinedTrophy)
            ->columnSpanFull()
            ->visible(fn (Event $record): bool => $record->is_pageant)
            ->schema(fn (Event $record, EventCatalog $events, PageantScores $scores): array => self::components($record, $events, $scores));
    }

    /**
     * @return array<int, Component>
     */
    private static function components(Event $record, EventCatalog $events, PageantScores $scores): array
    {
        $pageant = $events->find($record->id);

        if (! $pageant instanceof EventData) {
            return [];
        }

        $data = $scores->official($pageant);

        if ($data->segments === []) {
            return [Text::make('This pageant has no segments yet. Add them on the Segments tab below.')];
        }

        $components = [self::segmentStatus($data, $pageant)];

        if (! $data->isComplete()) {
            $components[] = Text::make(self::waitingText($data, $pageant))
                ->icon(Heroicon::OutlinedClock)
                ->color('warning')
                ->weight(FontWeight::SemiBold);

            return $components;
        }

        $components[] = self::ranking($data, $pageant);

        return $components;
    }

    private static function segmentStatus(PageantScoresData $data, EventData $pageant): RepeatableEntry
    {
        $rows = array_map(static fn (PageantSegmentStateData $state): array => [
            'segment' => self::label($pageant, $state),
            'weight' => WeightFormat::toDecimal($state->segment->segmentWeightHundredths ?? 0).' %',
            'status' => $state->isApproved() ? 'Approved' : 'Waiting for approval',
        ], $data->segments);

        return RepeatableEntry::make('segment_status')
            ->hiddenLabel()
            ->state($rows)
            ->table([TableColumn::make('Segment'), TableColumn::make('Weight'), TableColumn::make('Result')])
            ->schema([
                TextEntry::make('segment')->hiddenLabel()->weight(FontWeight::SemiBold),
                TextEntry::make('weight')->hiddenLabel(),
                TextEntry::make('status')
                    ->hiddenLabel()
                    ->badge()
                    ->color(static fn (?string $state): string => $state === 'Approved' ? 'success' : 'warning'),
            ]);
    }

    private static function waitingText(PageantScoresData $data, EventData $pageant): string
    {
        $missing = [];

        foreach ($data->segments as $state) {
            if (! $state->isApproved()) {
                $missing[] = self::label($pageant, $state);
            }
        }

        if ($missing === []) {
            return 'The ranking is not ready. The segment weights must total 100 and every segment needs a score for every entry.';
        }

        return 'Waiting for the approved result of '.implode(', ', $missing).'.';
    }

    private static function ranking(PageantScoresData $data, EventData $pageant): RepeatableEntry
    {
        $entries = [];

        foreach ($data->entries as $entry) {
            $entries[$entry->id] = $entry;
        }

        $rows = array_map(static function (PageantPlacementData $placement) use ($data, $entries): array {
            $row = [
                'place' => $placement->rank,
                'team' => self::teamLabel($entries[$placement->entryId] ?? null),
                'total' => ScoreText::fromThousandths($placement->totalThousandths),
            ];

            foreach ($data->segments as $state) {
                $row['s'.$state->segment->id] = ScoreText::fromThousandths($placement->contributionsThousandths[$state->segment->id] ?? 0);
            }

            return $row;
        }, $data->placements);

        $columns = [TableColumn::make('Place'), TableColumn::make('Team')];
        $cells = [
            TextEntry::make('place')
                ->hiddenLabel()
                ->badge()
                ->color(static fn (mixed $state): string => $state === 1 ? 'success' : 'gray')
                ->icon(static fn (mixed $state): ?Heroicon => $state === 1 ? Heroicon::OutlinedTrophy : null),
            TextEntry::make('team')->hiddenLabel()->weight(FontWeight::SemiBold),
        ];

        foreach ($data->segments as $state) {
            $columns[] = TableColumn::make(self::label($pageant, $state).' ('.WeightFormat::toDecimal($state->segment->segmentWeightHundredths ?? 0).' %)');
            $cells[] = TextEntry::make('s'.$state->segment->id)->hiddenLabel();
        }

        $columns[] = TableColumn::make('Total');
        $cells[] = TextEntry::make('total')->hiddenLabel()->weight(FontWeight::Bold);

        return RepeatableEntry::make('ranking')
            ->hiddenLabel()
            ->state($rows)
            ->table($columns)
            ->schema($cells);
    }

    private static function label(EventData $pageant, PageantSegmentStateData $state): string
    {
        $prefix = $pageant->name.SegmentRules::NAME_SEPARATOR;
        $name = $state->segment->name;

        return str_starts_with($name, $prefix) ? mb_substr($name, mb_strlen($prefix)) : $name;
    }

    private static function teamLabel(?EntryData $entry): string
    {
        if (! $entry instanceof EntryData) {
            return '';
        }

        return $entry->teamCode.' - '.$entry->squadName.($entry->label === null ? '' : ' ('.$entry->label.')');
    }
}
