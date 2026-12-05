<?php

declare(strict_types=1);

namespace App\Features\Settings\Models\Traits\Tables;

use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Models\Document;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Number;

trait DocumentTableTrait
{
    /**
     * @return array<int, Column>
     */
    public static function getTableSchema(): array
    {
        $timezone = config()->string('sems.display_timezone');

        return [
            TextColumn::make('title')
                ->label('Title')
                ->icon(Heroicon::OutlinedDocumentText)
                ->description(fn (Document $record): string => $record->original_name)
                ->searchable()
                ->sortable(),
            TextColumn::make('kind')
                ->label('Kind')
                ->badge()
                ->formatStateUsing(fn (Document $record): string => $record->kind->label().($record->panel === null ? '' : ' for '.$record->panel->label()))
                ->color(fn (Document $record): string => $record->kind === DocumentKind::Guideline ? 'primary' : 'gray'),
            TextColumn::make('size')
                ->label('Size')
                ->formatStateUsing(fn (int $state): string => Number::fileSize($state))
                ->visibleFrom('md'),
            TextColumn::make('created_at')
                ->label('Uploaded at ('.$timezone.')')
                ->dateTime('Y-m-d H:i', $timezone)
                ->sortable(),
        ];
    }
}
