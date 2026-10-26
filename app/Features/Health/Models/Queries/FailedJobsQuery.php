<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\DTOs\QueueTablesData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Support\DisplayTime;
use App\Features\Health\Support\Row;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use stdClass;

final readonly class FailedJobsQuery
{
    public const string NAME = 'Failed jobs';

    public function __construct(
        private ConnectionInterface $database,
        private QueueTablesData $tables,
        private SettingsReader $settings,
        private DisplayTime $display,
    ) {}

    public function card(): HealthCardData
    {
        $threshold = max(1, $this->settings->integer(SettingKey::HealthFailedJobsThreshold));
        $row = $this->row();
        $total = Row::integer($row, 'total');
        $latest = Row::moment($row, 'latest');
        $alert = "Alert at {$threshold} or more.";

        if ($total === 0) {
            return new HealthCardData(self::NAME, 'None', HealthStatus::Ok, "No job has failed. {$alert}", 'no job has failed.');
        }

        return new HealthCardData(
            self::NAME,
            "{$total} failed",
            $total >= $threshold ? HealthStatus::Critical : HealthStatus::Warning,
            ($latest instanceof CarbonImmutable ? 'Latest failure '.$this->display->format($latest).'. ' : '').$alert,
            $latest instanceof CarbonImmutable ? 'the latest failure was '.$this->display->format($latest).'.' : ($total === 1 ? '1 job has failed.' : "{$total} jobs have failed."),
        );
    }

    private function row(): stdClass
    {
        $row = $this->database->table($this->tables->failedJobs)
            ->selectRaw('count(*) as total, max(failed_at) as latest')
            ->first();

        return $row instanceof stdClass ? $row : new stdClass;
    }
}
