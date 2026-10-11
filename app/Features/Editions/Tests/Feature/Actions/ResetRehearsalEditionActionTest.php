<?php

declare(strict_types=1);

use App\Features\Editions\Actions\ResetRehearsalEditionAction;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Exceptions\NotARehearsalEditionException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Support\EditionAuthorizer;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\PurgeLog;
use App\Features\Editions\Tests\Support\PurgerDeferredCleanup;
use App\Features\Editions\Tests\Support\PurgerFailing;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Tests\Support\Thrown;

/**
 * @param  iterable<int, RehearsalPurger>  $purgers
 */
function resetRehearsalAction(iterable $purgers): ResetRehearsalEditionAction
{
    return new ResetRehearsalEditionAction(
        $purgers,
        resolve(EditionAuthorizer::class),
        resolve(AuditRecorder::class),
        resolve(ConnectionInterface::class),
    );
}

it('runs every purger in ascending purge order and audits the reset', function (): void {
    $edition = Edition::factory()->rehearsal()->createOne();
    $log = new PurgeLog;

    $purged = resetRehearsalAction($log->inRegistrationOrder())->execute(ActorData::system(), $edition->id);

    expect($purged)->toBe(4);
    expect($log->calls)->toBe([
        'ten:'.$edition->id,
        'twenty:'.$edition->id,
        'thirty:'.$edition->id,
        'unordered:'.$edition->id,
    ]);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'rehearsal.reset',
        'actor_type' => 'system',
        'actor_id' => null,
        'subject_type' => 'edition',
        'subject_id' => $edition->id,
        'edition_id' => $edition->id,
        'before' => null,
        'after' => ['purgers' => 4],
        'reason' => 'rehearsal reset',
    ]]);
});

it('lets the system, an SSG officer and a JPG admin reset a rehearsal edition', function (string $who): void {
    $edition = Edition::factory()->rehearsal()->createOne();
    $actor = match ($who) {
        'system' => ActorData::system(),
        'ssg_officer' => Users::actor(Role::SsgOfficer),
        default => Users::actor(Role::JpgAdmin),
    };

    $purged = resetRehearsalAction([])->execute($actor, $edition->id);

    expect($purged)->toBe(0);
    expect(AuditLogReader::all()[0]['action'])->toBe('rehearsal.reset');
})->with(['system', 'ssg_officer', 'jpg_admin']);

it('refuses everyone else and audits the attempt without running a purger', function (Role $role): void {
    $edition = Edition::factory()->rehearsal()->createOne();
    $log = new PurgeLog;
    $actor = Users::actor($role);

    $attempt = function () use ($log, $actor, $edition): void {
        resetRehearsalAction($log->inRegistrationOrder())->execute($actor, $edition->id);
    };

    Thrown::by($attempt, ForbiddenException::class);

    expect($log->calls)->toBe([]);
    expect(AuditLogReader::all()[0]['action'])->toBe('auth.denied');
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('refuses a judge actor', function (): void {
    $edition = Edition::factory()->rehearsal()->createOne();

    $attempt = function () use ($edition): void {
        resetRehearsalAction([])->execute(Users::judge(), $edition->id);
    };

    expect(Thrown::by($attempt, ForbiddenException::class)->problemType()->status())->toBe(403);
});

it('refuses a real edition and a closed real edition without touching any data', function (string $state): void {
    $edition = $state === 'active' ? Edition::factory()->real()->active()->createOne() : Edition::factory()->real()->closed()->createOne();
    $log = new PurgeLog;

    $attempt = function () use ($log, $edition): void {
        resetRehearsalAction($log->inRegistrationOrder())->execute(ActorData::system(), $edition->id);
    };

    $exception = Thrown::by($attempt, NotARehearsalEditionException::class);

    expect($exception->problemDetail())->toBe('Only a rehearsal edition can be reset.');
    expect($log->calls)->toBe([]);
    expect(AuditLogReader::all())->toBe([]);
})->with(['active', 'closed']);

it('reports an unknown edition', function (): void {
    $attempt = function (): void {
        resetRehearsalAction([])->execute(ActorData::system(), 9999);
    };

    expect(Thrown::by($attempt, EditionNotFoundException::class)->problemType()->status())->toBe(404);
});

it('rolls the whole reset back when a purger fails, audit included', function (): void {
    $edition = Edition::factory()->rehearsal()->createOne();
    $log = new PurgeLog;
    $purgers = [...$log->inRegistrationOrder(), new PurgerFailing];

    $attempt = function () use ($purgers, $edition): void {
        resetRehearsalAction($purgers)->execute(ActorData::system(), $edition->id);
    };

    Thrown::by($attempt, RuntimeException::class);

    expect(AuditLogReader::all())->toBe([]);
});

it('resolves the tagged purgers of the application from the container', function (): void {
    $edition = Edition::factory()->rehearsal()->createOne();

    $purged = resolve(ResetRehearsalEditionAction::class)->execute(ActorData::system(), $edition->id);

    expect($purged)->toBeGreaterThanOrEqual(2);
});

it('runs what a purger deferred until the commit only after every purger finished', function (): void {
    $edition = Edition::factory()->rehearsal()->createOne();
    $log = new PurgeLog;
    $purgers = [...$log->inRegistrationOrder(), new PurgerDeferredCleanup($log, resolve(Connection::class))];

    resetRehearsalAction($purgers)->execute(ActorData::system(), $edition->id);

    expect($log->calls)->toBe([
        'ten:'.$edition->id,
        'deferred:registered:'.$edition->id,
        'twenty:'.$edition->id,
        'thirty:'.$edition->id,
        'unordered:'.$edition->id,
        'deferred:ran:'.$edition->id,
    ]);
});

it('never runs what a purger deferred when a later purger fails and the reset rolls back', function (): void {
    $edition = Edition::factory()->rehearsal()->createOne();
    $log = new PurgeLog;
    $purgers = [new PurgerDeferredCleanup($log, resolve(Connection::class)), new PurgerFailing];

    $attempt = function () use ($purgers, $edition): void {
        resetRehearsalAction($purgers)->execute(ActorData::system(), $edition->id);
    };

    Thrown::by($attempt, RuntimeException::class);

    expect($log->calls)->toBe(['deferred:registered:'.$edition->id])
        ->and(AuditLogReader::all())->toBe([]);
});
