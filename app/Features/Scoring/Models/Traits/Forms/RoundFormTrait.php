<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Traits\Forms;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Support\SessionRules;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Models\Round;
use App\Filament\Components\Support\DisplayTimezone;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

trait RoundFormTrait
{
    /**
     * @return array<int, Section>
     */
    public static function getForm(): array
    {
        return [
            Section::make('Round')
                ->description('Which event the round belongs to and where it sits in the running order.')
                ->icon(Heroicon::OutlinedQueueList)
                ->columns(2)
                ->schema([
                    Select::make('event_id')
                        ->label('Event')
                        ->required()
                        ->searchable()
                        ->native(false)
                        ->live()
                        ->disabledOn('edit')
                        ->prefixIcon(Heroicon::OutlinedTrophy)
                        ->placeholder('Search for an event')
                        ->getSearchResultsUsing(fn (string $search, EventCatalog $events): array => $events->search($search))
                        ->getOptionLabelUsing(fn (mixed $value, EventCatalog $events): ?string => self::eventName($value, $events))
                        ->afterStateUpdated(function (Set $set): void {
                            $set('entry_order', []);
                            $set('side_1', null);
                            $set('side_2', null);
                        })
                        ->columnSpanFull(),
                    TextInput::make('name')
                        ->label('Round name')
                        ->trim()
                        ->maxLength(255)
                        ->placeholder('For example, Semifinal')
                        ->helperText('Optional. Left empty, the round is named Round and its sequence, such as Round 3.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('sequence')
                        ->label('Sequence')
                        ->required()
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(65535)
                        ->prefix('#')
                        ->placeholder('1')
                        ->helperText('Position of the round within the event.')
                        ->live(onBlur: true)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Schedule')
                ->description('When and where the round is played, in '.DisplayTimezone::name().' time. Rounds of one event may spread over several days.')
                ->icon(Heroicon::OutlinedClock)
                ->columns(2)
                ->schema(self::getScheduleFields()),
            Section::make('Matchup')
                ->description('A match is one game between two sides. A ranked round, such as a heat or a quiz round, ranks every entry.')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->columns(2)
                ->schema([
                    Select::make('format')
                        ->label('Format')
                        ->required()
                        ->native(false)
                        ->options(self::formatOptions())
                        ->default(RoundFormat::Ranked->value)
                        ->live()
                        ->disabled(fn (?Round $record, EventResultGuard $results): bool => self::eventHasResults($record, $results))
                        ->dehydrated()
                        ->columnSpanFull(),
                    self::sideField(RoundSideData::FIRST),
                    self::sideField(RoundSideData::SECOND),
                ]),
            Section::make('Judging and order')
                ->description('Whether judges score the round and the order the entries perform in.')
                ->icon(Heroicon::OutlinedStar)
                ->columns(2)
                ->schema([
                    Select::make('kind')
                        ->label('Kind')
                        ->required()
                        ->native(false)
                        ->options(self::kindOptions())
                        ->disabled(fn (?Round $record, EventResultGuard $results): bool => self::eventHasResults($record, $results))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedStar)
                        ->helperText(fn (?Round $record, EventResultGuard $results): string => self::eventHasResults($record, $results) ? 'Locked: the event of this round already has results.' : 'Judged rounds collect scores from judges. Informational rounds only record the order.')
                        ->columnSpanFull(),
                    TextInput::make('weight')
                        ->label('Weight')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(100)
                        ->suffix('%')
                        ->visible(fn (Get $get): bool => $get('kind') === RoundKind::Judged->value)
                        ->helperText('Only for events that combine rounds by weight. The weights of the judged rounds must total 100 before the final ranking is tabulated.')
                        ->columnSpanFull(),
                    Select::make('entry_order')
                        ->label('Performance order')
                        ->multiple()
                        ->reorderable()
                        ->native(false)
                        ->placeholder('Choose the entries in the order they perform')
                        ->helperText('Pick an event first. Drag to reorder.')
                        ->options(fn (Get $get, EventCatalog $events): array => self::entryOptions($get('event_id'), $events))
                        ->columnSpanFull(),
                ]),
        ];
    }

    /**
     * @return array<int, DateTimePicker|Select|TextInput>
     */
    public static function getScheduleFields(): array
    {
        return [
            DateTimePicker::make('starts_at')
                ->label('Starts')
                ->seconds(false)
                ->timezone(DisplayTimezone::name())
                ->prefixIcon(Heroicon::OutlinedCalendarDays)
                ->columnSpan(['default' => 2, 'md' => 1]),
            DateTimePicker::make('ends_at')
                ->label('Ends')
                ->seconds(false)
                ->timezone(DisplayTimezone::name())
                ->after('starts_at')
                ->prefixIcon(Heroicon::OutlinedCalendarDays)
                ->helperText('Optional. Must be after the start.')
                ->columnSpan(['default' => 2, 'md' => 1]),
            Select::make('venue_id')
                ->label('Venue')
                ->options(fn (SessionRules $schedule): array => $schedule->venueOptions())
                ->searchable()
                ->native(false)
                ->prefixIcon(Heroicon::OutlinedMapPin)
                ->placeholder('Not set')
                ->columnSpan(['default' => 2, 'md' => 1]),
            TextInput::make('day_number')
                ->label('Day number')
                ->numeric()
                ->minValue(0)
                ->maxValue(99.9)
                ->step(0.1)
                ->prefix('Day')
                ->columnSpan(['default' => 2, 'md' => 1]),
        ];
    }

    private static function sideField(int $side): Select
    {
        return Select::make('side_'.$side)
            ->label('Side '.$side)
            ->native(false)
            ->searchable()
            ->placeholder('A team, or the winner or loser of an earlier round')
            ->visible(fn (Get $get): bool => $get('format') === RoundFormat::Match->value)
            ->required(fn (Get $get): bool => $get('format') === RoundFormat::Match->value)
            ->options(fn (Get $get, ?Round $record, EventCatalog $events, RoundCatalog $rounds): array => self::sideOptions($get('event_id'), $get('sequence'), $record, $events, $rounds))
            ->afterStateHydrated(function (Select $component, ?Round $record) use ($side): void {
                if ($record instanceof Round) {
                    $component->state($record->sideChoices()[$side - 1] ?? null);
                }
            })
            ->columnSpan(['default' => 2, 'md' => 1]);
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function sideOptions(mixed $eventId, mixed $sequence, ?Round $record, EventCatalog $events, RoundCatalog $rounds): array
    {
        if (! is_numeric($eventId)) {
            return [];
        }

        $teams = [];

        foreach (self::entryOptions($eventId, $events) as $entryId => $label) {
            $teams[RoundSideData::entryChoice($entryId)] = $label;
        }

        $earlier = [];

        foreach ($rounds->forEvent((int) $eventId) as $round) {
            if ($round->id === $record?->id || (is_numeric($sequence) && $round->sequence >= (int) $sequence)) {
                continue;
            }

            foreach (SideOutcome::cases() as $outcome) {
                $earlier[RoundSideData::sourceChoice($outcome, $round->id)] = $outcome->placeholder($round->name);
            }
        }

        return array_filter(['Teams' => $teams, 'Earlier rounds' => $earlier]);
    }

    /**
     * @return array<string, string>
     */
    private static function formatOptions(): array
    {
        $options = [];

        foreach (RoundFormat::cases() as $format) {
            $options[$format->value] = $format->getLabel();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function kindOptions(): array
    {
        $options = [];

        foreach (RoundKind::cases() as $kind) {
            $options[$kind->value] = $kind->getLabel();
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private static function entryOptions(mixed $eventId, EventCatalog $events): array
    {
        if (! is_numeric($eventId)) {
            return [];
        }

        $options = [];

        foreach ($events->entries((int) $eventId) as $entry) {
            $options[$entry->id] = $entry->teamCode.' - '.$entry->squadName.($entry->label === null ? '' : ' ('.$entry->label.')');
        }

        return $options;
    }

    private static function eventHasResults(?Round $record, EventResultGuard $results): bool
    {
        return $record instanceof Round && $results->hasResults($record->event_id);
    }

    private static function eventName(mixed $value, EventCatalog $events): ?string
    {
        return is_numeric($value) ? $events->find((int) $value)?->name : null;
    }
}
