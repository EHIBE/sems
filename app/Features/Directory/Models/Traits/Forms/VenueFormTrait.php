<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Traits\Forms;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

trait VenueFormTrait
{
    /**
     * @return array<int, Section>
     */
    public static function getForm(): array
    {
        return [
            Section::make('Venue')
                ->description('A place where events are held. Events pick their venue from this list.')
                ->icon(Heroicon::OutlinedMapPin)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Name')
                        ->placeholder('University Gymnasium')
                        ->prefixIcon(Heroicon::OutlinedMapPin)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->columnSpanFull(),
                    Textarea::make('notes')
                        ->label('Notes')
                        ->placeholder('Capacity, entrances, equipment on site')
                        ->helperText('Optional. Up to 2000 characters.')
                        ->trim()
                        ->rows(3)
                        ->maxLength(2000)
                        ->columnSpanFull(),
                ]),
        ];
    }
}
