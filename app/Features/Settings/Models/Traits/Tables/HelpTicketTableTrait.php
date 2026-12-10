<?php

declare(strict_types=1);

namespace App\Features\Settings\Models\Traits\Tables;

use App\Features\Settings\Models\HelpTicket;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Str;

trait HelpTicketTableTrait
{
    /**
     * @return array<int, Column>
     */
    public static function getTableSchema(bool $showRequester): array
    {
        $timezone = config()->string('sems.display_timezone');

        return [
            TextColumn::make('subject')
                ->label('Subject')
                ->icon(Heroicon::OutlinedLifebuoy)
                ->description(fn (HelpTicket $record): string => Str::limit($record->message, 120))
                ->searchable()
                ->wrap(),
            ...($showRequester ? [TextColumn::make('requester_name')
                ->label('From')
                ->description(fn (HelpTicket $record): string => Str::headline($record->panel))
                ->searchable()] : []),
            TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->formatStateUsing(fn (HelpTicket $record): string => $record->status->label())
                ->color(fn (HelpTicket $record): string => $record->status->color())
                ->sortable(),
            TextColumn::make('reply')
                ->label('Reply')
                ->placeholder('No reply yet')
                ->limit(80)
                ->wrap()
                ->visibleFrom('md'),
            TextColumn::make('replier_name')
                ->label('Answered by')
                ->state(fn (HelpTicket $record): string => $record->answeredByLabel())
                ->icon(Heroicon::OutlinedUserCircle),
            TextColumn::make('created_at')
                ->label('Opened at ('.$timezone.')')
                ->dateTime('Y-m-d H:i', $timezone)
                ->sortable(),
        ];
    }
}
