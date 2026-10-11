<?php

declare(strict_types=1);

namespace App\Features\Health\Actions;

use App\Features\Health\DTOs\QueueTablesData;
use App\Features\Health\Exceptions\InvalidHealthActionException;
use App\Features\Health\Exceptions\NotFoundException;
use App\Features\Health\Policies\HealthAccess;
use App\Features\Health\Support\HealthAuthorizer;
use App\Features\Health\Support\JobPayload;
use App\Features\Health\Support\Row;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\ConnectionInterface;
use stdClass;

#[RequiresAbility(HealthAccess::RETRY_JOB_ABILITY)]
final readonly class RetryFailedJobAction
{
    public function __construct(
        private HealthAuthorizer $authorizer,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private QueueTablesData $tables,
        private Kernel $artisan,
    ) {}

    public function execute(ActorData $actor, int $failedJobId): void
    {
        $this->authorizer->authorize($actor, 'retryJob', HealthAccess::RETRY_JOB_ABILITY, 'retry a failed job', AuditSubject::FailedJob, $failedJobId);

        $this->database->transaction(function () use ($actor, $failedJobId): void {
            $this->retry($actor, $failedJobId);
        });
    }

    private function retry(ActorData $actor, int $failedJobId): void
    {
        $job = $this->database->table($this->tables->failedJobs)
            ->where('id', $failedJobId)
            ->lockForUpdate()
            ->first(['id', 'uuid', 'queue', 'payload']);

        if (! $job instanceof stdClass) {
            throw NotFoundException::for('failed job');
        }

        $uuid = Row::text($job, 'uuid');

        $this->artisan->call('queue:retry', ['id' => [$uuid]]);

        if ($this->database->table($this->tables->failedJobs)->where('id', $failedJobId)->exists()) {
            throw InvalidHealthActionException::retryDidNotRun();
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JobRetried,
            actor: $actor,
            subject: AuditSubject::FailedJob,
            subjectId: $failedJobId,
            after: [
                'uuid' => $uuid,
                'queue' => Row::text($job, 'queue'),
                'job' => JobPayload::displayName(Row::text($job, 'payload')),
            ],
            reason: 'Failed job put back on the queue',
        ));
    }
}
