<?php

declare(strict_types=1);

namespace App\Features\Audit\Filament\Support;

use App\Features\Audit\Models\AuditLogEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class AuditLogDetail
{
    public static function configure(Schema $schema): Schema
    {
        $timezone = config()->string('uss.display_timezone');

        return $schema->components([
            Section::make('Entry')
                ->columns(2)
                ->schema([
                    TextEntry::make('occurred_at')
                        ->label('Occurred at ('.$timezone.')')
                        ->dateTime('Y-m-d H:i:s', $timezone),
                    TextEntry::make('action')
                        ->state(fn (AuditLogEntry $record): string => $record->action->value),
                    TextEntry::make('actor')
                        ->state(fn (AuditLogEntry $record): string => AuditLogLabels::actor($record)),
                    TextEntry::make('subject')
                        ->state(fn (AuditLogEntry $record): ?string => AuditLogLabels::subject($record))
                        ->placeholder('-'),
                    TextEntry::make('edition')
                        ->state(fn (AuditLogEntry $record): ?string => AuditLogLabels::edition($record))
                        ->placeholder('-'),
                    TextEntry::make('ip')
                        ->label('IP address')
                        ->placeholder('-'),
                    TextEntry::make('user_agent')
                        ->label('User agent')
                        ->placeholder('-')
                        ->columnSpanFull(),
                    TextEntry::make('reason')
                        ->placeholder('-')
                        ->columnSpanFull(),
                ]),
            Grid::make(2)->schema([
                Section::make('Before')->schema([
                    KeyValueEntry::make('before')
                        ->hiddenLabel()
                        ->state(fn (AuditLogEntry $record): array => AuditLogLabels::pairs($record->before))
                        ->placeholder('No values recorded'),
                ]),
                Section::make('After')->schema([
                    KeyValueEntry::make('after')
                        ->hiddenLabel()
                        ->state(fn (AuditLogEntry $record): array => AuditLogLabels::pairs($record->after))
                        ->placeholder('No values recorded'),
                ]),
            ]),
        ]);
    }
}
