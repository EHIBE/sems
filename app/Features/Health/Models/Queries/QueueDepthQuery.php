<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\DTOs\QueueTablesData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Support\Row;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;
use stdClass;

final readonly class QueueDepthQuery
{
    public const string NAME = 'Queue depth';

    public const int WARNING_AFTER_MINUTES = 5;

    public const int CRITICAL_AFTER_MINUTES = 15;

    public function __construct(
        private ConnectionInterface $database,
        private QueueTablesData $tables,
        private Clock $clock,
        private int $warningAfterMinutes = self::WARNING_AFTER_MINUTES,
        private int $criticalAfterMinutes = self::CRITICAL_AFTER_MINUTES,
    ) {}

    public function card(): HealthCardData
    {
        $now = $this->clock->now()->getTimestamp();
        $row = $this->row($now);
        $ready = Row::integer($row, 'ready');
        $oldest = Row::nullableInteger($row, 'oldest');
        $waitingSeconds = $oldest === null ? 0 : max(0, $now - $oldest);

        return new HealthCardData(
            self::NAME,
            "{$ready} waiting",
            $this->statusOf($waitingSeconds),
            $this->detail($row, $ready, $waitingSeconds),
            $this->summary($row, $ready, $waitingSeconds),
        );
    }

    private function row(int $now): stdClass
    {
        $row = $this->database->table($this->tables->jobs)->selectRaw(
            'count(case when reserved_at is null and available_at <= ? then 1 end) as ready, '
            .'count(case when reserved_at is not null then 1 end) as running, '
            .'count(case when reserved_at is null and available_at > ? then 1 end) as delayed_jobs, '
            .'min(case when reserved_at is null and available_at <= ? then available_at end) as oldest',
            [$now, $now, $now],
        )->first();

        return $row instanceof stdClass ? $row : new stdClass;
    }

    private function statusOf(int $waitingSeconds): HealthStatus
    {
        return match (true) {
            $waitingSeconds > $this->criticalAfterMinutes * 60 => HealthStatus::Critical,
            $waitingSeconds > $this->warningAfterMinutes * 60 => HealthStatus::Warning,
            default => HealthStatus::Ok,
        };
    }

    private function detail(stdClass $row, int $ready, int $waitingSeconds): string
    {
        $running = Row::integer($row, 'running');
        $delayed = Row::integer($row, 'delayed_jobs');
        $oldest = $ready > 0 ? ' Oldest waiting job: '.intdiv($waitingSeconds, 60).' min.' : '';

        return "{$running} running, {$delayed} delayed.{$oldest} Warning after {$this->warningAfterMinutes} min of waiting, critical after {$this->criticalAfterMinutes} min.";
    }

    private function summary(stdClass $row, int $ready, int $waitingSeconds): string
    {
        $running = Row::integer($row, 'running');
        $delayed = Row::integer($row, 'delayed_jobs');
        $later = $delayed > 0 ? ", {$delayed} scheduled for later" : '';

        if ($ready === 0) {
            return ($running === 0 ? 'nothing is waiting or running' : "{$running} running, nothing waiting").$later.'.';
        }

        $runningText = $running === 0 ? ' and none is running' : ", {$running} running";

        return 'the oldest job has waited '.$this->duration(intdiv($waitingSeconds, 60)).$runningText.$later.'.';
    }

    private function duration(int $minutes): string
    {
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $minutes < 1 => 'under a minute',
            $minutes < 60 => "{$minutes} min",
            $minutes < 1440 => $rest === 0 ? "{$hours} h" : "{$hours} h {$rest} min",
            default => $days === 1 ? '1 day' : "{$days} days",
        };
    }
}
