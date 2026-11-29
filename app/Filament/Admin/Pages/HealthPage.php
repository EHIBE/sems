<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Features\Health\Actions\RefreshReverbCheckAction;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Models\Queries\DiskFreeQuery;
use App\Features\Health\Models\Queries\FailedJobsQuery;
use App\Features\Health\Models\Queries\HealthReport;
use App\Features\Health\Models\Queries\LastBackupQuery;
use App\Features\Health\Models\Queries\LastReleaseRunQuery;
use App\Features\Health\Models\Queries\QueueDepthQuery;
use App\Features\Health\Models\Queries\ReleaseLagQuery;
use App\Features\Health\Models\Queries\ReverbConnectionQuery;
use App\Features\Health\Models\Queries\SchedulerHeartbeatQuery;
use App\Features\Health\Models\Queries\VersionsQuery;
use App\Filament\Components\Concerns\HealthPageAccess;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\DetailedProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

final class HealthPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::System;

    protected static ?string $navigationLabel = 'Health';

    protected static ?string $title = 'System health';

    protected static ?string $slug = 'health';

    protected static ?int $navigationSort = 10;

    private HealthReport $report;

    public static function canAccess(): bool
    {
        return HealthPageAccess::allows('view');
    }

    public function boot(HealthReport $report): void
    {
        $this->report = $report;
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function getSubheading(): string
    {
        return 'Queue, scheduler, release, realtime, backup and disk readings. The cards refresh every 30 seconds.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 3])
                ->key('cards')
                ->poll('30s')
                ->schema(fn (): array => array_map($this->section(...), $this->report->cards())),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Refresh and check Reverb')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (RefreshReverbCheckAction $refresh): void {
                    $this->checkReverb($refresh);
                }),
            Action::make('systemSettings')
                ->label('Thresholds and flags')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->url(fn (): string => route('filament.admin.pages.system-settings')),
        ];
    }

    private function checkReverb(RefreshReverbCheckAction $refresh): void
    {
        try {
            $reading = $refresh->execute(PanelActor::current());
        } catch (ProblemException $problemException) {
            DetailedProblemNotification::make($problemException)->send();

            return;
        }

        $notification = Notification::make()->title($reading->isReachable ? 'Reverb is reachable' : 'Reverb is not reachable');

        ($reading->isReachable ? $notification->success() : $notification->danger())->send();
    }

    private function section(HealthCardData $card): Section
    {
        return Section::make($card->name)
            ->icon($this->icon($card->name))
            ->iconColor($card->status->getColor())
            ->description($card->detail)
            ->schema([
                TextEntry::make('reading')
                    ->hiddenLabel()
                    ->state($card->value)
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold),
                TextEntry::make('status')
                    ->label('Status')
                    ->state($card->status->label())
                    ->badge()
                    ->color($card->status->getColor())
                    ->icon($card->status->getIcon()),
            ]);
    }

    private function icon(string $cardName): Heroicon
    {
        return match ($cardName) {
            QueueDepthQuery::NAME => Heroicon::OutlinedQueueList,
            FailedJobsQuery::NAME => Heroicon::OutlinedExclamationTriangle,
            SchedulerHeartbeatQuery::NAME => Heroicon::OutlinedClock,
            ReleaseLagQuery::NAME => Heroicon::OutlinedRocketLaunch,
            LastReleaseRunQuery::NAME => Heroicon::OutlinedMegaphone,
            ReverbConnectionQuery::NAME => Heroicon::OutlinedSignal,
            LastBackupQuery::NAME => Heroicon::OutlinedCloudArrowUp,
            DiskFreeQuery::NAME => Heroicon::OutlinedServerStack,
            VersionsQuery::NAME => Heroicon::OutlinedCpuChip,
            default => Heroicon::OutlinedHeart,
        };
    }
}
