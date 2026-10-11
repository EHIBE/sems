<?php

declare(strict_types=1);

use App\Features\Health\Actions\RetryFailedJobAction;
use App\Features\Health\Exceptions\ForbiddenException;
use App\Features\Health\Exceptions\InvalidHealthActionException;
use App\Features\Health\Exceptions\NotFoundException;
use App\Features\Health\Tests\Support\Attempt;
use App\Features\Health\Tests\Support\AuditRows;
use App\Features\Health\Tests\Support\FailingAuditRecorder;
use App\Features\Health\Tests\Support\QueueRows;
use App\Features\Health\Tests\Support\RecordingKernel;
use App\Features\Health\Tests\Support\Users;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\instance;

function healthRetry(ActorData $actor, int $failedJobId): void
{
    resolve(RetryFailedJobAction::class)->execute($actor, $failedJobId);
}

it('puts a failed job back on the queue, removes it from the failed list and audits it', function (): void {
    $admin = Users::with(Role::JpgAdmin);
    $id = QueueRows::failed('uuid-retry', displayName: 'App\\Jobs\\SendReminder', queue: 'notifications');
    QueueRows::failed('uuid-other');

    healthRetry($admin->toActorData(), $id);

    $queued = DB::table('jobs')->first();

    expect(QueueRows::failures())->toBe(1)
        ->and(DB::table('failed_jobs')->where('uuid', 'uuid-other')->exists())->toBeTrue()
        ->and(QueueRows::jobs())->toBe(1)
        ->and($queued?->queue)->toBe('notifications');

    $rows = AuditRows::all('job.retried');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_type'])->toBe('user')
        ->and($rows[0]['actor_id'])->toBe($admin->toActorData()->id)
        ->and($rows[0]['subject_type'])->toBe('failed_job')
        ->and($rows[0]['subject_id'])->toBe($id)
        ->and(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of([
            'uuid' => 'uuid-retry',
            'queue' => 'notifications',
            'job' => 'App\\Jobs\\SendReminder',
        ]));
});

it('keeps the payload data of the job out of the audit row', function (): void {
    $id = QueueRows::failed('uuid-secret', secret: 'PIN-482913');

    healthRetry(Users::actor(Role::JpgAdmin), $id);

    expect(json_encode(DB::table('audit_log')->get(), JSON_THROW_ON_ERROR))->not->toContain('PIN-482913');
});

it('refuses everyone but the jpg administrator, audits the attempt and touches nothing', function (string $name): void {
    $id = QueueRows::failed('uuid-retry');
    $actor = Users::named($name);

    Attempt::failing(function () use ($actor, $id): void {
        healthRetry($actor, $id);
    }, ForbiddenException::class);

    $rows = AuditRows::all('auth.denied');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['reason'])->toBe('health.retry_job')
        ->and($rows[0]['subject_type'])->toBe('failed_job')
        ->and($rows[0]['subject_id'])->toBe($id)
        ->and(QueueRows::failures())->toBe(1)
        ->and(QueueRows::jobs())->toBe(0)
        ->and(AuditRows::count('job.retried'))->toBe(0);
})->with(['ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge', 'system']);

it('reports a forbidden problem for a refused retry', function (): void {
    $coa = Users::actor(Role::CoaMember);

    $exception = Attempt::failing(function () use ($coa): void {
        healthRetry($coa, 1);
    }, ForbiddenException::class);

    expect($exception->problemType())->toBe(ProblemType::Forbidden)
        ->and($exception->getMessage())->toBe('You are not allowed to retry a failed job.');
});

it('refuses a job that is not in the failed list and writes no retry audit row', function (): void {
    $admin = Users::actor(Role::JpgAdmin);

    $exception = Attempt::failing(function () use ($admin): void {
        healthRetry($admin, 9999);
    }, NotFoundException::class);

    expect($exception->problemType())->toBe(ProblemType::NotFound)
        ->and(AuditRows::count('job.retried'))->toBe(0)
        ->and(QueueRows::jobs())->toBe(0);
});

it('refuses a second retry of the same job', function (): void {
    $id = QueueRows::failed('uuid-retry');
    $admin = Users::actor(Role::JpgAdmin);

    healthRetry($admin, $id);

    Attempt::failing(function () use ($admin, $id): void {
        healthRetry($admin, $id);
    }, NotFoundException::class);

    expect(QueueRows::jobs())->toBe(1)
        ->and(AuditRows::count('job.retried'))->toBe(1);
});

it('rolls the retry back when the audit row cannot be written', function (): void {
    $id = QueueRows::failed('uuid-retry');
    $admin = Users::actor(Role::JpgAdmin);
    instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::JobRetried));

    $exception = Attempt::failing(function () use ($admin, $id): void {
        healthRetry($admin, $id);
    }, RuntimeException::class);

    expect($exception->getMessage())->toBe('The audit log is unavailable.')
        ->and(QueueRows::failures())->toBe(1)
        ->and(QueueRows::jobs())->toBe(0);
});

it('stops when the command leaves the job in the failed list', function (): void {
    $id = QueueRows::failed('uuid-retry');
    $admin = Users::actor(Role::JpgAdmin);
    $kernel = new RecordingKernel;
    instance(Kernel::class, $kernel);

    $exception = Attempt::failing(function () use ($admin, $id): void {
        healthRetry($admin, $id);
    }, InvalidHealthActionException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($kernel->calls)->toBe([['queue:retry', ['id' => ['uuid-retry']]]])
        ->and(QueueRows::failures())->toBe(1)
        ->and(AuditRows::count('job.retried'))->toBe(0);
});
