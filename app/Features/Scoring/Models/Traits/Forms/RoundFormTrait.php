<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Traits\Forms;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Models\Round;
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
                        })
                        ->columnSpanFull(),
                    TextInput::make('name')
                        ->label('Round name')
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->placeholder('For example, Semi final')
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
                        ->columnSpan(['default' => 2, 'md' => 1]),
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
            $options[$entry->id] = $entry->departmentCode.' - '.$entry->teamName.($entry->label === null ? '' : ' ('.$entry->label.')');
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
