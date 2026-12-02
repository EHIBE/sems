<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Traits\Infolists;

use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Directory\Contracts\CategoryList;
use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Models\Event;
use App\Features\Events\Support\PointsFormat;
use App\Filament\Components\Support\DisplayTimezone;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

trait EventInfolistTrait
{
    /**
     * @return array<int, Section>
     */
    public static function getInfolist(): array
    {
        return [
            Section::make('Event')
                ->description('What the event is and how it is scored.')
                ->icon(Heroicon::OutlinedTrophy)
                ->columns(3)
                ->schema([
                    TextEntry::make('name')
                        ->label('Name')
                        ->weight(FontWeight::SemiBold)
                        ->copyable(),
                    TextEntry::make('category')
                        ->label('Category')
                        ->badge()
                        ->color('gray')
                        ->icon(Heroicon::OutlinedTag)
                        ->placeholder('No category')
                        ->state(fn (Event $record, CategoryList $categories): string => $categories->find($record->category_id)->name ?? ''),
                    TextEntry::make('scoring_format')
                        ->label('Scoring format')
                        ->badge(),
                    TextEntry::make('competition_format')
                        ->label('Competition format')
                        ->badge(),
                    TextEntry::make('grand_final_reset')
                        ->label('Grand Final Reset')
                        ->state(fn (Event $record): string => $record->has_grand_final_reset ? 'Played when needed' : 'Not played')
                        ->visible(fn (Event $record): bool => $record->competition_format === CompetitionFormat::DoubleElimination),
                    TextEntry::make('match_scores')
                        ->label('Match scores')
                        ->state(fn (Event $record): string => self::periodSummary($record->matchSettings())),
                    TextEntry::make('kind')
                        ->label('Type')
                        ->badge()
                        ->icon(Heroicon::OutlinedRectangleStack)
                        ->color(fn (?string $state): string => $state === 'Pageant' ? 'primary' : 'info')
                        ->state(fn (Event $record): ?string => $record->is_pageant ? 'Pageant' : ($record->isSegment() ? 'Segment' : null))
                        ->placeholder('Plain event')
                        ->visible(fn (Event $record): bool => $record->is_pageant || $record->isSegment()),
                    TextEntry::make('segment_of')
                        ->label('Segment of')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->state(fn (Event $record): ?string => $record->isSegment() ? $record->pageant?->name : null)
                        ->visible(fn (Event $record): bool => $record->isSegment()),
                    TextEntry::make('segment_weight')
                        ->label('Weight in the pageant')
                        ->badge()
                        ->color('gray')
                        ->state(fn (Event $record): ?string => $record->segmentWeightHundredths() === null ? null : WeightFormat::toDecimal($record->segmentWeightHundredths()).' %')
                        ->visible(fn (Event $record): bool => $record->isSegment()),
                ]),
            Section::make('Scoring policy')
                ->description('How ties, forfeits and several rounds are turned into points.')
                ->icon(Heroicon::OutlinedScale)
                ->columns(3)
                ->schema([
                    TextEntry::make('tie_policy')
                        ->label('Tie policy')
                        ->badge(),
                    TextEntry::make('forfeit_policy')
                        ->label('Forfeit policy')
                        ->badge(),
                    TextEntry::make('round_rule')
                        ->label('Round combination rule')
                        ->badge(),
                    TextEntry::make('one_place_per_college')
                        ->label('One place per college')
                        ->state(fn (Event $record): string => $record->one_place_per_college ? 'Yes, only the best entry of a college places' : 'No'),
                ]),
            Section::make('Status')
                ->description('Whether the event counts, who scores it and when its result is released.')
                ->icon(Heroicon::OutlinedFlag)
                ->columns(['default' => 2, 'md' => 4])
                ->schema([
                    IconEntry::make('is_scored')->label('Scored')->boolean(),
                    IconEntry::make('is_judged')->label('Judged')->boolean(),
                    IconEntry::make('locked')
                        ->label('Result approved')
                        ->boolean()
                        ->trueIcon(Heroicon::OutlinedLockClosed)
                        ->falseIcon(Heroicon::OutlinedLockOpen)
                        ->state(fn (Event $record): bool => $record->hasApprovedResult()),
                    IconEntry::make('is_open_to_public')
                        ->label('Open to the public')
                        ->boolean(),
                    IconEntry::make('releases_results')
                        ->label('Results released publicly')
                        ->boolean()
                        ->state(fn (Event $record): bool => $record->releases_results && ! $record->isSegment())
                        ->tooltip(fn (Event $record): string => $record->isSegment() ? 'A segment is never released on its own' : ($record->releases_results ? 'Approved results reach the public page' : 'Results are never shown on the public page')),
                    TextEntry::make('release_delay_override')
                        ->label('Release delay (minutes)')
                        ->placeholder('Edition default')
                        ->visible(fn (Event $record): bool => $record->releases_results && ! $record->isSegment()),
                ]),
            Section::make('Schedule')
                ->description('Sessions of this event in Asia/Manila time.')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->schema([
                    TextEntry::make('sessions')
                        ->hiddenLabel()
                        ->state(fn (Event $record, EventCatalog $events): array => self::sessionLines($events->sessions($record->id)))
                        ->listWithLineBreaks()
                        ->placeholder('No sessions scheduled'),
                ]),
            Section::make('Entries')
                ->description('Teams and teams that take part.')
                ->icon(Heroicon::OutlinedUserGroup)
                ->schema([
                    TextEntry::make('entries')
                        ->hiddenLabel()
                        ->state(fn (Event $record, EventCatalog $events): array => self::entryLines($events->entries($record->id)))
                        ->listWithLineBreaks()
                        ->placeholder('No entries'),
                ]),
            Section::make('Points table')
                ->description('Points awarded to each rank.')
                ->icon(Heroicon::OutlinedTableCells)
                ->schema([
                    TextEntry::make('points_table')
                        ->hiddenLabel()
                        ->state(fn (Event $record, EventCatalog $events): array => self::pointsLines($events->pointsTable($record->id)->tenthsByRank))
                        ->listWithLineBreaks()
                        ->placeholder('No points table'),
                ]),
            Section::make('Volunteers')
                ->description('Volunteers who enter the result of this event.')
                ->icon(Heroicon::OutlinedUserGroup)
                ->schema([
                    TextEntry::make('volunteers')
                        ->hiddenLabel()
                        ->state(fn (Event $record, VolunteerList $volunteers): array => self::volunteerLines($record, $volunteers))
                        ->listWithLineBreaks()
                        ->placeholder('No volunteers assigned'),
                ]),
        ];
    }

    /**
     * @param  array<int, SessionData>  $sessions
     * @return array<int, string>
     */
    private static function sessionLines(array $sessions): array
    {
        $timezone = DisplayTimezone::name();
        $lines = [];

        foreach ($sessions as $session) {
            $line = $session->startsAt->setTimezone($timezone)->format('D j M Y H:i');

            if ($session->endsAt !== null) {
                $line .= ' - '.$session->endsAt->setTimezone($timezone)->format('H:i');
            }

            if ($session->venueName !== null) {
                $line .= ', '.$session->venueName;
            }

            if ($session->label !== null) {
                $line .= ' ('.$session->label.')';
            }

            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * @param  array<int, EntryData>  $entries
     * @return array<int, string>
     */
    private static function entryLines(array $entries): array
    {
        $lines = [];

        foreach ($entries as $entry) {
            $lines[] = $entry->teamCode.' - '.$entry->squadName.($entry->label === null ? '' : ' ('.$entry->label.')');
        }

        return $lines;
    }

    /**
     * @param  array<int, int>  $tenthsByRank
     * @return array<int, string>
     */
    private static function pointsLines(array $tenthsByRank): array
    {
        $lines = [];

        foreach ($tenthsByRank as $rank => $tenths) {
            $lines[] = 'Rank '.$rank.': '.PointsFormat::toDecimal($tenths).' points';
        }

        return $lines;
    }

    /**
     * @return array<int, string>
     */
    private static function volunteerLines(Event $event, VolunteerList $volunteers): array
    {
        $flags = [];

        foreach ($event->volunteerAssignments()->get(['id', 'event_id', 'user_id', 'is_primary']) as $assignment) {
            $flags[$assignment->user_id] = $assignment->is_primary;
        }

        $lines = [];

        foreach ($volunteers->byIds(array_keys($flags)) as $volunteer) {
            $lines[] = $volunteer->name.' ('.$volunteer->username.')'.($flags[$volunteer->id] ? ', primary' : '');
        }

        return $lines;
    }

    private static function periodSummary(MatchSettingsData $match): string
    {
        if (! $match->hasPeriods()) {
            return 'Total score only';
        }

        $extra = $match->hasExtraPeriod() ? ', then '.$match->extraPeriodLabel.' if level' : '';

        return $match->periodCount.' '.$match->periodLabel.'s ('.$match->finalPeriodCount.' in the final), '.mb_strtolower($match->periodWinnerRule->getLabel()).$extra;
    }
}
