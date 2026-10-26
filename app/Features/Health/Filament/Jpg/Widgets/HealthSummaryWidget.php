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
use Filament\Widgets\Widget;
use Illuminate\Support\Str;

/**
 * @phpstan-type ReadingRow array{label: string, value: string, detail: string, tone: ?string, icon: Heroicon, url: ?string, loud: bool, attributes: array<string, string>}
 */
final class HealthSummaryWidget extends Widget
{
    protected static ?int $sort = 10;

    protected ?string $pollingInterval = '30s';

    protected string $view = 'filament.widgets.reading-rows';

    protected int|string|array $columnSpan = 'full';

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
     * @return array{heading: string, description: string, pollingInterval: ?string, rows: list<ReadingRow>}
     */
    protected function getViewData(): array
    {
        return [
            'heading' => 'System health',
            'description' => 'Refreshes every 30 seconds. Select a reading to open its page.',
            'pollingInterval' => $this->pollingInterval,
            'rows' => $this->rows(),
        ];
    }

    /**
     * @return list<ReadingRow>
     */
    private function rows(): array
    {
        if (! HealthPageAccess::allows('view')) {
            return [[
                'label' => 'System health',
                'value' => 'Unavailable',
                'detail' => 'The health readings are for the JPG administrator.',
                'tone' => null,
                'icon' => Heroicon::OutlinedMinusCircle,
                'url' => null,
                'loud' => false,
                'attributes' => [],
            ]];
        }

        return [
            $this->row('Queue', $this->queue->card(), HealthPage::getUrl()),
            $this->row('Failed jobs', $this->failedJobs->card(), FailedJobsPage::getUrl()),
            $this->row('Last backup', $this->backup->card(), BackupPage::getUrl()),
            $this->row('Scheduler', $this->scheduler->card(), HealthPage::getUrl()),
        ];
    }

    /**
     * @return ReadingRow
     */
    private function row(string $label, HealthCardData $card, string $url): array
    {
        return [
            'label' => $label,
            'value' => $card->value,
            'detail' => $card->status->label().': '.$this->firstSentence($card->detail),
            'tone' => $card->status->getColor(),
            'icon' => $card->status->getIcon(),
            'url' => $url,
            'loud' => $card->status === HealthStatus::Critical,
            'attributes' => ['data-health-status' => $card->status->value],
        ];
    }

    private function firstSentence(string $detail): string
    {
        $sentence = Str::before($detail, '. ');

        return str_ends_with($sentence, '.') ? $sentence : $sentence.'.';
    }
}
