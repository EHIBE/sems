<?php

declare(strict_types=1);

namespace App\Features\Notifications\Filament\Jpg\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Filament\Support\NotificationLogFilters;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Shared\Authorization\Actor;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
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

    protected static string|UnitEnum|null $navigationGroup = 'System';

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

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        $displayTimezone = config()->string('uss.display_timezone');
        $editionNames = [];

        foreach (resolve(CurrentEdition::class)->all() as $edition) {
            $editionNames[$edition->id] = $edition->name;
        }

        return $table
            ->query(NotificationLogEntry::query())
            ->columns([
                TextColumn::make('created_at')
                    ->label('Logged at ('.$displayTimezone.')')
                    ->dateTime('Y-m-d H:i:s', $displayTimezone)
                    ->sortable(),
                TextColumn::make('edition_id')
                    ->label('Edition')
                    ->formatStateUsing(static fn (mixed $state): string => is_int($state) ? ($editionNames[$state] ?? '#'.$state) : '-')
                    ->sortable(),
                TextColumn::make('notification_type')
                    ->label('Type')
                    ->formatStateUsing(static fn (string $state): string => NotificationType::tryFrom($state)?->label() ?? $state)
                    ->sortable(),
                TextColumn::make('subject_id')
                    ->label('Subject')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('channel')
                    ->label('Channel')
                    ->badge()
                    ->formatStateUsing(static fn (NotificationChannel $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('recipient_type')
                    ->label('Recipient')
                    ->formatStateUsing(static fn (NotificationLogEntry $record): string => $record->recipient_id === null
                        ? $record->recipient_type
                        : $record->recipient_type.' #'.$record->recipient_id),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(static fn (DeliveryStatus $state): string => $state->label())
                    ->color(static fn (DeliveryStatus $state): string => match ($state) {
                        DeliveryStatus::Sent => 'success',
                        DeliveryStatus::Failed => 'danger',
                        DeliveryStatus::Skipped => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('attempts')
                    ->label('Attempts')
                    ->sortable(),
                TextColumn::make('error')
                    ->label('Error')
                    ->limit(self::ERROR_PREVIEW_LENGTH)
                    ->tooltip(static fn (NotificationLogEntry $record): ?string => $record->error !== null && mb_strlen($record->error) > self::ERROR_PREVIEW_LENGTH ? $record->error : null)
                    ->placeholder('-'),
            ])
            ->filters(NotificationLogFilters::all($editionNames), layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(self::DEFAULT_PER_PAGE)
            ->paginationPageOptions([self::DEFAULT_PER_PAGE, 50, self::MAX_PER_PAGE])
            ->poll('30s')
            ->emptyStateHeading('No notification attempts match')
            ->emptyStateDescription('Every delivery attempt on every channel is listed here, newest first.')
            ->striped();
    }
}
