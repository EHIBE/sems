<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Features\Health\Actions\TriggerBackupAction;
use App\Features\Health\DTOs\BackupDestinationData;
use App\Features\Health\Enums\BackupScope;
use App\Features\Health\Models\Queries\BackupDestinationsQuery;
use App\Features\Health\Support\BackupQueueMarker;
use App\Features\Health\Support\DisplayTime;
use App\Filament\Components\Concerns\HealthPageAccess;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\DetailedProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

final class BackupPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowUp;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::System;

    protected static ?string $navigationLabel = 'Backups';

    protected static ?string $title = 'Backups';

    protected static ?string $slug = 'backups';

    protected static ?int $navigationSort = 30;

    private BackupDestinationsQuery $destinations;

    private BackupQueueMarker $marker;

    private SettingsReader $settings;

    private DisplayTime $display;

    public static function canAccess(): bool
    {
        return HealthPageAccess::allows('view');
    }

    public function boot(
        BackupDestinationsQuery $destinations,
        BackupQueueMarker $marker,
        SettingsReader $settings,
        DisplayTime $display,
    ): void {
        $this->destinations = $destinations;
        $this->marker = $marker;
        $this->settings = $settings;
        $this->display = $display;
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Schedule')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->description(fn (): string => $this->scheduleText())
                ->schema([
                    TextEntry::make('pending')
                        ->label('Backup queue')
                        ->state(fn (): string => $this->pendingText())
                        ->icon(Heroicon::OutlinedClock)
                        ->weight(FontWeight::SemiBold),
                ]),
            EmbeddedTable::make(),
        ]);
    }

    public function getSubheading(): string
    {
        return 'Nightly full backups and the optional 15 minute database backups. A backup runs on the queue.';
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->records())
            ->columns([
                TextColumn::make('disk')
                    ->label('Disk')
                    ->weight(FontWeight::Bold)
                    ->icon(Heroicon::OutlinedServerStack)
                    ->description('Backup destination'),
                TextColumn::make('state')
                    ->label('State')
                    ->badge()
                    ->color(static fn (string $state): string => $state === 'Reachable' ? 'success' : 'danger')
                    ->icon(static fn (string $state): Heroicon => $state === 'Reachable' ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedXCircle),
                TextColumn::make('newest')
                    ->label('Newest backup')
                    ->icon(Heroicon::OutlinedClock)
                    ->tooltip('Shown in Asia/Manila time'),
                TextColumn::make('count')
                    ->label('Backups kept')
                    ->suffix(' archives')
                    ->toggleable()
                    ->visibleFrom('md'),
            ])
            ->heading('Backup disks')
            ->description('Every disk the backups are written to, with its newest archive and how many are kept.')
            ->defaultSort('disk')
            ->paginated(false)
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedCloudArrowUp)
            ->emptyStateHeading('No backup disk')
            ->emptyStateDescription('No backup disk is configured.');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->backupAction('runBackup', 'Run backup now', BackupScope::Full, 'The database and the private files are backed up on the queue. This can take several minutes.'),
            $this->backupAction('runDatabaseBackup', 'Back up the database only', BackupScope::Database, 'Only the database is backed up on the queue. This is quick.')
                ->color('gray'),
            Action::make('systemSettings')
                ->label('Backup flag')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->url(fn (): string => route('filament.admin.pages.system-settings')),
        ];
    }

    private function backupAction(string $name, string $label, BackupScope $scope, string $description): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedCloudArrowUp)
            ->requiresConfirmation()
            ->modalHeading($label)
            ->modalDescription($description)
            ->visible(static fn (): bool => HealthPageAccess::allows('triggerBackup'))
            ->action(function (TriggerBackupAction $trigger) use ($scope): void {
                try {
                    $trigger->execute(PanelActor::current(), $scope);
                } catch (ProblemException $problemException) {
                    DetailedProblemNotification::make($problemException)->send();

                    return;
                }

                Notification::make()->success()->title('Backup queued')->body($scope->label().' will be backed up by the queue worker.')->send();
            });
    }

    private function scheduleText(): string
    {
        return $this->settings->boolean(SettingKey::FlagFrequentBackups)
            ? 'The database is backed up every 15 minutes, because the frequent backup flag is on. A full backup runs every night.'
            : 'A full backup runs every night. Turn on the frequent backup flag in the system settings to back up the database every 15 minutes.';
    }

    private function pendingText(): string
    {
        $requestedAt = $this->marker->requestedAt();

        return $requestedAt instanceof CarbonImmutable
            ? 'A backup was requested '.$this->display->format($requestedAt).' and has not finished yet.'
            : 'No backup is waiting on the queue.';
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function records(): array
    {
        $records = [];

        foreach ($this->destinations->all() as $destination) {
            $records[$destination->diskName] = $this->record($destination);
        }

        return $records;
    }

    /**
     * @return array<string, mixed>
     */
    private function record(BackupDestinationData $destination): array
    {
        return [
            'disk' => $destination->diskName,
            'state' => $destination->isReachable ? 'Reachable' : 'Unreachable',
            'newest' => $destination->newestAt instanceof CarbonImmutable ? $this->display->format($destination->newestAt) : 'None',
            'count' => $destination->backupCount,
        ];
    }
}
