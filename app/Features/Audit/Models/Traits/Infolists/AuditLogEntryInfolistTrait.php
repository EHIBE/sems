<?php

declare(strict_types=1);

namespace App\Features\Audit\Models\Traits\Infolists;

use App\Features\Audit\Models\AuditLogEntry;
use App\Filament\Components\Labels\AuditLogLabels;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

trait AuditLogEntryInfolistTrait
{
    /**
     * @return array<int, Section|Grid>
     */
    public static function getInfolist(bool $isScoped = false): array
    {
        $timezone = config()->string('sems.display_timezone');

        return [
            Section::make('What happened')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->description('The change that was recorded and the moment it happened.')
                ->columns(3)
                ->schema([
                    TextEntry::make('occurred_at')
                        ->label('Occurred at ('.$timezone.')')
                        ->icon(Heroicon::OutlinedClock)
                        ->dateTime('Y-m-d H:i:s', $timezone),
                    TextEntry::make('action')
                        ->badge()
                        ->state(fn (AuditLogEntry $record): string => AuditLogLabels::action($record->action))
                        ->color(fn (AuditLogEntry $record): string => AuditLogLabels::actionColor($record->action))
                        ->icon(fn (AuditLogEntry $record): Heroicon => AuditLogLabels::actionIcon($record->action)),
                    TextEntry::make('action_code')
                        ->label('Action code')
                        ->state(fn (AuditLogEntry $record): string => $record->action->value)
                        ->fontFamily('mono')
                        ->copyable(),
                    TextEntry::make('reason')
                        ->placeholder('-')
                        ->columnSpanFull(),
                ]),
            Section::make('Who and what it touched')
                ->icon(Heroicon::OutlinedUserGroup)
                ->description('The actor, the record that changed and the edition it belongs to.')
                ->columns(2)
                ->schema([
                    TextEntry::make('actor_kind')
                        ->label('Actor kind')
                        ->badge()
                        ->state(fn (AuditLogEntry $record): string => AuditLogLabels::actorKind($record->actor_type))
                        ->color(fn (AuditLogEntry $record): string => AuditLogLabels::actorKindColor($record->actor_type))
                        ->icon(fn (AuditLogEntry $record): Heroicon => AuditLogLabels::actorKindIcon($record->actor_type)),
                    TextEntry::make('actor')
                        ->state(fn (AuditLogEntry $record): string => AuditLogLabels::actor($record)),
                    TextEntry::make('subject')
                        ->state(fn (AuditLogEntry $record): ?string => AuditLogLabels::subject($record))
                        ->placeholder('-'),
                    TextEntry::make('edition')
                        ->state(fn (AuditLogEntry $record): ?string => AuditLogLabels::edition($record))
                        ->placeholder('-'),
                ]),
            ...($isScoped ? [] : [Section::make('Request')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->description('Where the request came from.')
                ->columns(3)
                ->schema([
                    TextEntry::make('ip')
                        ->label('IP address')
                        ->placeholder('-')
                        ->copyable(),
                    TextEntry::make('user_agent')
                        ->label('User agent')
                        ->placeholder('-')
                        ->columnSpan(2),
                ])]),
            Grid::make(2)->schema([
                Section::make('Before')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->description('Values before the change.')
                    ->schema([
                        KeyValueEntry::make('before')
                            ->hiddenLabel()
                            ->state(fn (AuditLogEntry $record): array => AuditLogLabels::pairs($record->before))
                            ->placeholder('No values recorded'),
                    ]),
                Section::make('After')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->description('Values after the change.')
                    ->schema([
                        KeyValueEntry::make('after')
                            ->hiddenLabel()
                            ->state(fn (AuditLogEntry $record): array => AuditLogLabels::pairs($record->after))
                            ->placeholder('No values recorded'),
                    ]),
            ]),
        ];
    }
}
