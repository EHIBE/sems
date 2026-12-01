<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Filament\Components\Filters\NotificationLogFilters;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Authorization\Actor;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class NotificationLogPage extends Page implements HasTable
{
    use InteractsWithTable;

    private const int DEFAULT_PER_PAGE = 25;

    private const int MAX_PER_PAGE = 100;

    private const int ERROR_PREVIEW_LENGTH = 80;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::System;

    protected static ?string $navigationLabel = 'Notification log';

    protected static ?string $title = 'Notification log';

    protected static ?string $slug = 'notification-log';

    protected static ?int $navigationSort = 90;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', NotificationLogEntry::class);
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function getSubheading(): string
    {
        return 'Every delivery attempt on every channel, newest first. The log is append only and holds no message text.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        $displayTimezone = config()->string('sems.display_timezone');
        $editionNames = [];
        $rehearsals = [];

        foreach (resolve(CurrentEdition::class)->all() as $edition) {
            $editionNames[$edition->id] = $edition->name;
            $rehearsals[$edition->id] = $edition->isRehearsal();
        }

        return $table
            ->query(NotificationLogEntry::query())
            ->columns([
                TextColumn::make('created_at')
                    ->label('Logged at')
                    ->dateTime('j M Y, H:i:s', $displayTimezone)
                    ->icon(Heroicon::OutlinedClock)
                    ->tooltip('Shown in '.$displayTimezone.' time')
                    ->sortable(),
                TextColumn::make('notification_type')
                    ->label('Notification')
                    ->weight(FontWeight::Bold)
                    ->formatStateUsing(static fn (string $state): string => NotificationType::tryFrom($state)?->label() ?? $state)
                    ->description(static fn (NotificationLogEntry $record): ?string => $record->subject_id === null ? null : 'Subject #'.$record->subject_id)
                    ->sortable(),
                TextColumn::make('channel')
                    ->label('Channel')
                    ->badge()
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('edition_id')
                    ->label('Edition')
                    ->icon(Heroicon::OutlinedFlag)
                    ->formatStateUsing(static fn (mixed $state): string => is_int($state) ? ($editionNames[$state] ?? '#'.$state) : '-')
                    ->description(static fn (NotificationLogEntry $record): ?string => $record->edition_id !== null && ($rehearsals[$record->edition_id] ?? false) ? 'Rehearsal edition' : null)
                    ->toggleable()
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('recipient_type')
                    ->label('Recipient')
                    ->icon(Heroicon::OutlinedUser)
                    ->formatStateUsing(static fn (NotificationLogEntry $record): string => $record->recipient_id === null
                        ? $record->recipient_type
                        : $record->recipient_type.' #'.$record->recipient_id)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('attempts')
                    ->label('Attempts')
                    ->numeric()
                    ->tooltip('How many times the delivery was tried')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('subject_id')
                    ->label('Subject id')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('error')
                    ->label('Error')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->iconColor('danger')
                    ->limit(self::ERROR_PREVIEW_LENGTH)
                    ->tooltip(static fn (NotificationLogEntry $record): ?string => $record->error !== null && mb_strlen($record->error) > self::ERROR_PREVIEW_LENGTH ? $record->error : null)
                    ->placeholder('-')
                    ->wrap()
                    ->toggleable()
                    ->visibleFrom('md'),
            ])
            ->filters(NotificationLogFilters::all($editionNames), layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(self::DEFAULT_PER_PAGE)
            ->paginationPageOptions([self::DEFAULT_PER_PAGE, 50, self::MAX_PER_PAGE])
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedBellSlash)
            ->emptyStateHeading('No notification attempts match')
            ->emptyStateDescription('Every delivery attempt on every channel is listed here, newest first.')
            ->striped();
    }
}
