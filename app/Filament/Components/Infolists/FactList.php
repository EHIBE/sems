<?php

declare(strict_types=1);

namespace App\Filament\Components\Infolists;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

final class FactList
{
    /**
     * @param  array<array-key, string>  $lines
     */
    public static function section(string $heading, Heroicon $icon, array $lines, string $empty, bool $collapsible = false): Section
    {
        return Section::make($heading)
            ->icon($icon)
            ->compact()
            ->collapsible($collapsible)
            ->schema([self::entry($lines, $empty)]);
    }

    /**
     * @param  array<array-key, string>  $lines
     */
    public static function entry(array $lines, string $empty): TextEntry
    {
        return TextEntry::make('facts')
            ->hiddenLabel()
            ->state(array_values($lines))
            ->listWithLineBreaks()
            ->bulleted()
            ->placeholder($empty);
    }
}
