<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Traits\Forms;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

trait CategoryFormTrait
{
    private const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * @return array<int, Section>
     */
    public static function getForm(): array
    {
        return [
            Section::make('Identity')
                ->description('The category name people see and the slug the system uses to refer to it.')
                ->icon(Heroicon::OutlinedTag)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Name')
                        ->placeholder('Socio-cultural')
                        ->prefixIcon(Heroicon::OutlinedTag)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->placeholder('socio-cultural')
                        ->prefixIcon(Heroicon::OutlinedLink)
                        ->helperText('Lowercase words joined by hyphens, for example socio-cultural.')
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->regex(self::SLUG_PATTERN)
                        ->unique(ignoreRecord: true)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Display')
                ->description('How the category is coloured and where it sits in lists.')
                ->icon(Heroicon::OutlinedSwatch)
                ->columns(2)
                ->schema([
                    TextInput::make('color_token')
                        ->label('Colour token')
                        ->placeholder('blue')
                        ->prefixIcon(Heroicon::OutlinedSwatch)
                        ->helperText('The colour name used for this category, for example blue.')
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('sort')
                        ->label('Sort order')
                        ->prefixIcon(Heroicon::OutlinedBars3BottomLeft)
                        ->helperText('Lower numbers come first. Ties are ordered by name.')
                        ->suffix('position')
                        ->required()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->default(0)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
        ];
    }
}
