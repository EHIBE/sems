<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\FailedJobData;
use App\Features\Health\DTOs\FailedJobPageData;
use App\Features\Health\DTOs\QueueTablesData;
use App\Features\Health\Support\JobPayload;
use App\Features\Health\Support\Row;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

final readonly class FailedJobList
{
    public const int MAX_PER_PAGE = 100;

    private const int SUMMARY_LENGTH = 200;

    public function __construct(
        private ConnectionInterface $database,
        private QueueTablesData $tables,
    ) {}

    public function page(int $page, int $perPage): FailedJobPageData
    {
        $perPage = max(1, min(self::MAX_PER_PAGE, $perPage));
        $page = max(1, $page);

        $rows = $this->database->table($this->tables->failedJobs)
            ->select(['id', 'uuid', 'queue', 'payload', 'exception', 'failed_at'])
            ->orderByDesc('id')
            ->forPage($page, $perPage)
            ->get();

        $jobs = [];

        foreach ($rows as $row) {
            $jobs[] = new FailedJobData(
                Row::integer($row, 'id'),
                Row::text($row, 'uuid'),
                Row::text($row, 'queue'),
                JobPayload::displayName(Row::text($row, 'payload')),
                Row::moment($row, 'failed_at') ?? CarbonImmutable::createFromTimestampUTC(0),
                $this->summaryOf(Row::text($row, 'exception')),
            );
        }

        return new FailedJobPageData($jobs, $this->database->table($this->tables->failedJobs)->count());
    }

    private function summaryOf(string $exception): string
    {
        $token = strtok($exception, "\n");
        $firstLine = trim($token === false ? '' : $token);

        return Str::limit($firstLine, self::SUMMARY_LENGTH);
    }
}
