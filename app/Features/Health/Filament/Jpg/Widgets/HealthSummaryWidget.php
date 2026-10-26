<?php

declare(strict_types=1);

namespace App\Features\Health\Filament\Jpg\Widgets;

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Filament\Jpg\Pages\BackupPage;
use App\Features\Health\Filament\Jpg\Pages\FailedJobsPage;
use App\Features\Health\Filament\Jpg\Pages\HealthPage;
use App\Features\Health\Filament\Support\HealthPageAccess;
use App\Features\Health\Models\Queries\FailedJobsQuery;
use App\Features\Health\Models\Queries\LastBackupQuery;
use App\Features\Health\Models\Queries\QueueDepthQuery;
use App\Features\Health\Models\Queries\SchedulerHeartbeatQuery;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Str;

final class HealthSummaryWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected ?string $pollingInterval = '30s';

    protected ?string $heading = 'System health';

    protected ?string $description = 'Refreshes every 30 seconds. Select a reading to open its page.';

    protected int|string|array $columnSpan = 'full';

    protected int|array|null $columns = ['default' => 2, 'xl' => 4];

    private QueueDepthQuery $queue;

    private FailedJobsQuery $failedJobs;

    private LastBackupQuery $backup;

    private SchedulerHeartbeatQuery $scheduler;

    public static function canView(): bool
    {
        return HealthPageAccess::allows('view');
    }

    public function boot(
        QueueDepthQuery $queue,
        FailedJobsQuery $failedJobs,
        LastBackupQuery $backup,
        SchedulerHeartbeatQuery $scheduler,
    ): void {
        $this->queue = $queue;
        $this->failedJobs = $failedJobs;
        $this->backup = $backup;
        $this->scheduler = $scheduler;
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        if (! HealthPageAccess::allows('view')) {
            return [
                Stat::make('System health', 'Unavailable')
                    ->description('The health readings are for the JPG administrator.')
                    ->descriptionIcon(Heroicon::OutlinedMinusCircle)
                    ->icon(Heroicon::OutlinedHeart)
                    ->color('gray'),
            ];
        }

        return [
            $this->stat('Queue', $this->queue->card(), Heroicon::OutlinedQueueList, HealthPage::getUrl()),
            $this->stat('Failed jobs', $this->failedJobs->card(), Heroicon::OutlinedExclamationTriangle, FailedJobsPage::getUrl()),
            $this->stat('Last backup', $this->backup->card(), Heroicon::OutlinedCloudArrowUp, BackupPage::getUrl()),
            $this->stat('Scheduler', $this->scheduler->card(), Heroicon::OutlinedClock, HealthPage::getUrl()),
        ];
    }

    private function stat(string $label, HealthCardData $card, Heroicon $icon, string $url): Stat
    {
        return Stat::make($label, $card->value)
            ->icon($icon)
            ->description($card->status->label().': '.$this->firstSentence($card->detail))
            ->descriptionIcon($card->status->getIcon())
            ->color($card->status->getColor())
            ->extraAttributes(['class' => $this->toneClass($card->status), 'data-health-status' => $card->status->value])
            ->url($url);
    }

    private function toneClass(HealthStatus $status): string
    {
        return match ($status) {
            HealthStatus::Critical => 'tabular-nums ring-2 ring-danger-600 bg-danger-50 dark:ring-danger-400 dark:bg-danger-500/15',
            HealthStatus::Warning => 'tabular-nums ring-1 ring-warning-500 dark:ring-warning-400',
            HealthStatus::Ok => 'tabular-nums',
        };
    }

    private function firstSentence(string $detail): string
    {
        $sentence = Str::before($detail, '. ');

        return str_ends_with($sentence, '.') ? $sentence : $sentence.'.';
    }
}
