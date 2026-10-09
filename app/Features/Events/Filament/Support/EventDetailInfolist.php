<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Support;

use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Directory\Contracts\CategoryList;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\Models\Event;
use App\Features\Events\Support\PointsFormat;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class EventDetailInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Event')
                ->columns(3)
                ->schema([
                    TextEntry::make('name')->label('Name'),
                    TextEntry::make('category')
                        ->label('Category')
                        ->state(fn (Event $record, CategoryList $categories): string => $categories->find($record->category_id)->name ?? ''),
                    TextEntry::make('scoring_format')
                        ->label('Scoring format')
                        ->state(fn (Event $record): string => EventLabels::scoringFormat($record->scoring_format)),
                    IconEntry::make('is_scored')->label('Scored')->boolean(),
                    IconEntry::make('is_judged')->label('Judged')->boolean(),
                    TextEntry::make('tie_policy')
                        ->label('Tie policy')
                        ->state(fn (Event $record): string => EventLabels::tiePolicy($record->tie_policy)),
                    TextEntry::make('forfeit_policy')
                        ->label('Forfeit policy')
                        ->state(fn (Event $record): string => EventLabels::forfeitPolicy($record->forfeit_policy)),
                    TextEntry::make('round_rule')
                        ->label('Round combination rule')
                        ->state(fn (Event $record): string => EventLabels::roundRule($record->round_rule)),
                    TextEntry::make('release_delay_override')
                        ->label('Release delay override (minutes)')
                        ->placeholder('Edition default'),
                    IconEntry::make('locked')
                        ->label('Result approved')
                        ->boolean()
                        ->state(fn (Event $record): bool => $record->hasApprovedResult()),
                ]),
            Section::make('Schedule')
                ->schema([
                    TextEntry::make('sessions')
                        ->hiddenLabel()
                        ->state(fn (Event $record, EventCatalog $events): array => self::sessionLines($events->sessions($record->id)))
                        ->listWithLineBreaks()
                        ->placeholder('No sessions scheduled'),
                ]),
            Section::make('Entries')
                ->schema([
                    TextEntry::make('entries')
                        ->hiddenLabel()
                        ->state(fn (Event $record, EventCatalog $events): array => self::entryLines($events->entries($record->id)))
                        ->listWithLineBreaks()
                        ->placeholder('No entries'),
                ]),
            Section::make('Points table')
                ->schema([
                    TextEntry::make('points_table')
                        ->hiddenLabel()
                        ->state(fn (Event $record, EventCatalog $events): array => self::pointsLines($events->pointsTable($record->id)->tenthsByRank))
                        ->listWithLineBreaks()
                        ->placeholder('No points table'),
                ]),
            Section::make('Volunteers')
                ->schema([
                    TextEntry::make('volunteers')
                        ->hiddenLabel()
                        ->state(fn (Event $record, VolunteerList $volunteers): array => self::volunteerLines($record, $volunteers))
                        ->listWithLineBreaks()
                        ->placeholder('No volunteers assigned'),
                ]),
        ]);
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
            $lines[] = $entry->departmentCode.' - '.$entry->teamName.($entry->label === null ? '' : ' ('.$entry->label.')');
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
}
