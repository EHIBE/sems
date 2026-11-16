<?php

declare(strict_types=1);

namespace App\Features\Editions\Models\Traits\Forms;

use App\Features\Editions\Models\Edition;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

trait EditionFormTrait
{
    /**
     * @return array<int, Section>
     */
    public static function getForm(): array
    {
        return [
            Section::make('Identity')
                ->description(fn (?Edition $record): string => $record instanceof Edition
                    ? self::describeForForm($record)
                    : 'The name people see and the year this edition belongs to.')
                ->icon(Heroicon::OutlinedIdentification)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Name')
                        ->placeholder('Intramurals 2026')
                        ->prefixIcon(Heroicon::OutlinedFlag)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('year')
                        ->label('Year')
                        ->placeholder('2026')
                        ->prefixIcon(Heroicon::OutlinedCalendar)
                        ->required()
                        ->integer()
                        ->minValue(1000)
                        ->maxValue(9999)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Dates')
                ->description('The first and last day of the intramurals.')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->columns(2)
                ->schema([
                    DatePicker::make('starts_on')
                        ->label('Starts on')
                        ->prefixIcon(Heroicon::OutlinedPlay)
                        ->required()
                        ->native(false)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    DatePicker::make('ends_on')
                        ->label('Ends on')
                        ->helperText('The same day as the start, or later.')
                        ->prefixIcon(Heroicon::OutlinedFlag)
                        ->required()
                        ->native(false)
                        ->afterOrEqual('starts_on')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Release')
                ->description('When verified results become visible on the public page.')
                ->icon(Heroicon::OutlinedClock)
                ->columns(2)
                ->schema([
                    TextInput::make('release_delay_minutes')
                        ->label('Release delay')
                        ->helperText('How long a verified result waits before the public page shows it. An event can override this.')
                        ->prefixIcon(Heroicon::OutlinedClock)
                        ->suffix('minutes')
                        ->required()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->default(Edition::DEFAULT_RELEASE_DELAY_MINUTES)
                        ->columnSpanFull(),
                ]),
        ];
    }

    private static function describeForForm(Edition $edition): string
    {
        return ucfirst($edition->kind->value).' edition, '.$edition->status->value.'.';
    }
}
