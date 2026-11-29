<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Traits\Forms;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\DTOs\AwardData;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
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
                ->description('COA assigns the winner in the final deliberation. The points go to the winning team total once a winner is set.')
                ->icon(Heroicon::OutlinedTrophy)
                ->columns(2)
                ->schema([
                    Select::make('event_id')
                        ->label('Event')
                        ->options(fn (EventCatalog $events): array => array_column(array_map(static fn (EventData $event): array => [$event->id, $event->name], $events->forCurrentEdition()), 1, 0))
                        ->required()
                        ->searchable()
                        ->native(false),
                    TextInput::make('title')
                        ->label('Title')
                        ->placeholder('Best Debater')
                        ->required()
                        ->minLength(AwardData::MINIMUM_TITLE_LENGTH)
                        ->maxLength(AwardData::MAXIMUM_TITLE_LENGTH),
                    TextInput::make('points')
                        ->label('Points')
                        ->helperText('Bonus points for the winning team, one decimal place at most. Enter 0 to recognise the winner without points.')
                        ->required()
                        ->default('0')
                        ->regex('/^\d{1,5}(\.\d)?$/'),
                ]),
        ];
    }
}
