<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Traits\Forms;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\DTOs\AwardData;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

trait AwardFormTrait
{
    /**
     * @return array<int, Component>
     */
    public static function getForm(): array
    {
        return [
            Section::make('Award')
                ->description('COA confirms each place in the final deliberation. The points of a place go to the team total once COA confirms it.')
                ->icon(Heroicon::OutlinedTrophy)
                ->columns(2)
                ->schema([
                    Select::make('event_id')
                        ->label('Event')
                        ->options(fn (EventCatalog $events): array => array_column(array_map(static fn (EventData $event): array => [$event->id, $event->name], array_filter($events->forCurrentEdition(), static fn (EventData $event): bool => ! $event->isSegment())), 1, 0))
                        ->placeholder('Whole edition, no event')
                        ->helperText('Leave empty for an award of the whole edition, such as Best Float. Choose a pageant for a Best in award, such as Best Advocacy.')
                        ->searchable()
                        ->live()
                        ->native(false),
                    TextInput::make('title')
                        ->label('Title')
                        ->placeholder('Best Debater')
                        ->required()
                        ->minLength(AwardData::MINIMUM_TITLE_LENGTH)
                        ->maxLength(AwardData::MAXIMUM_TITLE_LENGTH),
                    TextInput::make('points')
                        ->label('Points of the 1st place')
                        ->helperText('Bonus points for the winning team, one decimal place at most. Enter 0 to recognise the winner without points.')
                        ->required()
                        ->default('0')
                        ->regex('/^\d{1,5}(\.\d)?$/'),
                ]),
            Section::make('More places')
                ->description('For an award with several places, such as the Hiyas special awards of 250, 225, 200 and 175. A lower place never gets more points.')
                ->icon(Heroicon::OutlinedListBullet)
                ->collapsible()
                ->schema([
                    Repeater::make('places')
                        ->hiddenLabel()
                        ->addActionLabel('Add a place')
                        ->maxItems(AwardData::MAXIMUM_PLACES - 1)
                        ->defaultItems(0)
                        ->reorderable(false)
                        ->schema([
                            TextInput::make('points')
                                ->label('Points')
                                ->required()
                                ->regex('/^\d{1,5}(\.\d)?$/'),
                        ]),
                ]),
            Section::make('Best in segments')
                ->description('For a Best in award of a pageant: the segments that make it up and their weights, which total 100. The Pageant monitor suggests the places from the approved segment scores after deductions, separately for each pageant.')
                ->icon(Heroicon::OutlinedRectangleStack)
                ->visible(fn (Get $get, EventCatalog $events): bool => self::isPageant($events, $get('event_id')))
                ->schema([
                    Repeater::make('segments')
                        ->hiddenLabel()
                        ->addActionLabel('Add a segment')
                        ->defaultItems(0)
                        ->columns(['default' => 1, 'md' => 3])
                        ->schema([
                            Select::make('event_id')
                                ->label('Segment')
                                ->options(fn (Get $get, EventCatalog $events): array => self::segmentOptions($events, $get('../../event_id')))
                                ->required()
                                ->native(false)
                                ->columnSpan(['default' => 1, 'md' => 2]),
                            TextInput::make('weight')
                                ->label('Weight')
                                ->required()
                                ->numeric()
                                ->minValue(0.01)
                                ->maxValue(100)
                                ->step(0.01)
                                ->suffix('%'),
                        ]),
                ]),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function segmentOptions(EventCatalog $events, mixed $pageantId): array
    {
        $id = is_numeric($pageantId) ? (int) $pageantId : 0;
        $options = [];

        foreach ($events->forCurrentEdition() as $event) {
            if ($id !== 0 && $event->parentEventId === $id) {
                $options[$event->id] = $event->name;
            }
        }

        return $options;
    }

    private static function isPageant(EventCatalog $events, mixed $eventId): bool
    {
        $event = is_numeric($eventId) ? $events->find((int) $eventId) : null;

        return $event instanceof EventData && $event->isPageant;
    }
}
