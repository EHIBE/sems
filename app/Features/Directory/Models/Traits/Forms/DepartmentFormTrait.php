<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Traits\Forms;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

trait DepartmentFormTrait
{
    private const string HEX_COLOR_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    /**
     * @return array<int, Section>
     */
    public static function getForm(): array
    {
        return [
            Section::make('Identity')
                ->description('How the department is named on score sheets, rankings and reports.')
                ->icon(Heroicon::OutlinedIdentification)
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Code')
                        ->placeholder('CEAT')
                        ->helperText('A short unique code, shown on badges and rankings.')
                        ->prefixIcon(Heroicon::OutlinedHashtag)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('name')
                        ->label('Name')
                        ->placeholder('College of Engineering, Architecture and Technology')
                        ->prefixIcon(Heroicon::OutlinedBuildingOffice2)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('team_name')
                        ->label('Team name')
                        ->placeholder('CEAT Warriors')
                        ->helperText('The name the department competes under.')
                        ->prefixIcon(Heroicon::OutlinedUserGroup)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->columnSpanFull(),
                ]),
            Section::make('Colours')
                ->description('The three colours that represent the department. Pick a text colour that stays readable on the fill.')
                ->icon(Heroicon::OutlinedSwatch)
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    ColorPicker::make('color_fill')
                        ->label('Fill colour')
                        ->helperText('The main colour of the badge.')
                        ->required()
                        ->live()
                        ->regex(self::HEX_COLOR_PATTERN),
                    ColorPicker::make('color_text')
                        ->label('Text colour on the fill')
                        ->helperText('Used for the code written on the fill.')
                        ->required()
                        ->live()
                        ->regex(self::HEX_COLOR_PATTERN),
                    ColorPicker::make('color_outline')
                        ->label('Outline colour')
                        ->helperText('Leave empty when the fill needs no outline. White and yellow fills need one.')
                        ->live()
                        ->regex(self::HEX_COLOR_PATTERN),
                    Html::make(fn (Get $get): HtmlString => self::swatch($get('code'), $get('color_fill'), $get('color_text'), $get('color_outline')))
                        ->columnSpanFull(),
                ]),
        ];
    }

    private static function swatch(mixed $code, mixed $fill, mixed $text, mixed $outline): HtmlString
    {
        if (! self::isHex($fill) || ! self::isHex($text)) {
            return new HtmlString('');
        }

        $label = is_string($code) && trim($code) !== '' ? mb_substr(trim($code), 0, 12) : 'CODE';
        $border = self::isHex($outline) ? $outline : $fill;

        return new HtmlString(sprintf(
            '<span style="display:inline-block;padding:0.25rem 0.75rem;border-radius:9999px;font-weight:600;background:%s;color:%s;border:2px solid %s">%s</span>',
            e($fill),
            e($text),
            e($border),
            e($label),
        ));
    }

    /**
     * @phpstan-assert-if-true string $value
     */
    private static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match(self::HEX_COLOR_PATTERN, $value) === 1;
    }
}
