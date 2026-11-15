<?php

declare(strict_types=1);

use App\Features\Editions\Actions\ActivateEditionAction;
use App\Features\Editions\Actions\CloseEditionAction;
use App\Features\Editions\Contracts\DeliberationCloseGuard;
use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\DeliberationInProgressException;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Exceptions\ResultsWaitingForReleaseException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\FailingAuditRecorder;
use App\Features\Editions\Tests\Support\FixedCloseGuard;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseHas;

it('closes an active edition and audits the status change', function (): void {
    $actor = Users::actor(Role::Organizer);
    $edition = Edition::factory()->real()->active()->createOne();

    $closed = app(CloseEditionAction::class)->execute($actor, $edition->id);

    expect($closed->status)->toBe(EditionStatus::Closed);
    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'closed']);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'edition.updated',
        'actor_type' => 'user',
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $edition->id,
        'edition_id' => $edition->id,
        'before' => ['status' => 'active'],
        'after' => ['status' => 'closed'],
        'reason' => 'closed',
    ]]);
});

it('lets an SSG officer and a JPG admin close an edition', function (Role $role): void {
    $edition = Edition::factory()->active()->createOne();

    $closed = app(CloseEditionAction::class)->execute(Users::actor($role), $edition->id);

    expect($closed->status)->toBe(EditionStatus::Closed);
})->with([
    'organizer' => Role::Organizer,
    'admin' => Role::Admin,
]);

it('closes a draft edition that was never used', function (): void {
    $edition = Edition::factory()->draft()->createOne();

    app(CloseEditionAction::class)->execute(Users::actor(Role::Organizer), $edition->id);

    expect(AuditLogReader::all()[0]['before'])->toBe(['status' => 'draft']);
});

it('answers an edition that is already closed without a second audit row', function (): void {
    $edition = Edition::factory()->closed()->createOne();

    $closed = app(CloseEditionAction::class)->execute(Users::actor(Role::Organizer), $edition->id);

    expect($closed->status)->toBe(EditionStatus::Closed)
        ->and(AuditLogReader::all())->toBe([]);
});

it('frees the active real edition slot so the next edition can start', function (): void {
    $actor = Users::actor(Role::Organizer);
    $running = Edition::factory()->real()->active()->createOne();
    $next = Edition::factory()->real()->draft()->createOne();

    app(CloseEditionAction::class)->execute($actor, $running->id);
    $activated = app(ActivateEditionAction::class)->execute($actor, $next->id);

    expect($activated->status)->toBe(EditionStatus::Active);
    assertDatabaseHas('editions', ['id' => $running->id, 'status' => 'closed', 'active_real_slot' => null]);
});

it('reports an unknown edition as not found without auditing', function (): void {
    $attempt = fn (): mixed => app(CloseEditionAction::class)->execute(Users::actor(Role::Organizer), 999);

    $exception = Thrown::by($attempt, EditionNotFoundException::class);

    expect($exception->problemType())->toBe(ProblemType::NotFound);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses roles that may not manage editions and audits the denied attempt against the edition', function (ActorData $actor): void {
    $edition = Edition::factory()->active()->createOne();

    $attempt = fn (): mixed => app(CloseEditionAction::class)->execute($actor, $edition->id);

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'active']);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => $actor->kind->value,
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $edition->id,
        'edition_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'editions.manage: close',
    ]]);
})->with([
    'tabulator' => fn (): ActorData => Users::actor(Role::Tabulator),
    'publication' => fn (): ActorData => Users::actor(Role::Publication),
    'volunteer' => fn (): ActorData => Users::actor(Role::Volunteer),
    'judge' => fn (): ActorData => Users::judge(),
    'system' => ActorData::system(),
]);

it('rolls the close back when the audit row cannot be written', function (): void {
    $edition = Edition::factory()->active()->createOne();
    $actor = Users::actor(Role::Organizer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(CloseEditionAction::class)->execute($actor, $edition->id);

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'active']);
});

it('refuses to close a real edition while approved results wait for release and changes nothing', function (int $waiting, string $message): void {
    $guard = new FixedCloseGuard($waiting);
    app()->instance(EditionCloseGuard::class, $guard);
    $edition = Edition::factory()->real()->active()->createOne();

    $attempt = fn (): mixed => app(CloseEditionAction::class)->execute(Users::actor(Role::Organizer), $edition->id);

    $exception = Thrown::by($attempt, ResultsWaitingForReleaseException::class);

    expect($exception->problemType())->toBe(ProblemType::VersionConflict)
        ->and($exception->problemDetail())->toBe($message)
        ->and($exception->problemExtensions())->toBe(['edition_id' => $edition->id, 'waiting_results' => $waiting])
        ->and($guard->asked)->toBe([$edition->id]);
    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'active']);
    expect(AuditLogReader::all())->toBe([]);
})->with([
    'one result' => [1, '1 approved result is waiting for release, close the edition after it is published.'],
    'three results' => [3, '3 approved results are waiting for release, close the edition after they are published.'],
]);

it('refuses to close any edition while its final deliberation is in progress and changes nothing', function (bool $rehearsal): void {
    app()->instance(DeliberationCloseGuard::class, new class implements DeliberationCloseGuard
    {
        public function isDeliberating(int $editionId): bool
        {
            return true;
        }
    });
    $factory = Edition::factory()->active();
    $edition = ($rehearsal ? $factory->rehearsal() : $factory->real())->createOne();

    $exception = Thrown::by(fn (): mixed => app(CloseEditionAction::class)->execute(Users::actor(Role::Organizer), $edition->id), DeliberationInProgressException::class);

    expect($exception->problemType())->toBe(ProblemType::VersionConflict)
        ->and($exception->problemDetail())->toBe('The final deliberation is in progress, close the edition after COA finalizes it.');
    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'active']);
    expect(AuditLogReader::all())->toBe([]);
})->with(['real' => false, 'rehearsal' => true]);

it('closes a real edition once nothing waits for release', function (): void {
    $guard = new FixedCloseGuard(0);
    app()->instance(EditionCloseGuard::class, $guard);
    $edition = Edition::factory()->real()->active()->createOne();

    $closed = app(CloseEditionAction::class)->execute(Users::actor(Role::Organizer), $edition->id);

    expect($closed->status)->toBe(EditionStatus::Closed)
        ->and($guard->asked)->toBe([$edition->id]);
});

it('closes a rehearsal edition whatever the guard reports because a rehearsal never publishes', function (): void {
    $guard = new FixedCloseGuard(5);
    app()->instance(EditionCloseGuard::class, $guard);
    $edition = Edition::factory()->rehearsal()->active()->createOne();

    $closed = app(CloseEditionAction::class)->execute(Users::actor(Role::Organizer), $edition->id);

    expect($closed->status)->toBe(EditionStatus::Closed)
        ->and($guard->asked)->toBe([]);
});

it('answers an edition that is already closed without asking the guard', function (): void {
    $guard = new FixedCloseGuard(5);
    app()->instance(EditionCloseGuard::class, $guard);
    $edition = Edition::factory()->real()->closed()->createOne();

    $closed = app(CloseEditionAction::class)->execute(Users::actor(Role::Organizer), $edition->id);

    expect($closed->status)->toBe(EditionStatus::Closed)
        ->and($guard->asked)->toBe([]);
});

it('does not ask the guard for an actor that may not close editions', function (): void {
    $guard = new FixedCloseGuard(5);
    app()->instance(EditionCloseGuard::class, $guard);
    $edition = Edition::factory()->real()->active()->createOne();

    $attempt = fn (): mixed => app(CloseEditionAction::class)->execute(Users::actor(Role::Tabulator), $edition->id);

    expect($attempt)->toThrow(ForbiddenException::class);
    expect($guard->asked)->toBe([]);
});
