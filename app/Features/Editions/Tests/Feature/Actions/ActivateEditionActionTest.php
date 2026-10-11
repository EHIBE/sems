<?php

declare(strict_types=1);

use App\Features\Editions\Actions\ActivateEditionAction;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\ActiveEditionExistsException;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\FailingAuditRecorder;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Support\Facades\DB;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseHas;

it('activates a draft real edition and audits the status change', function (): void {
    $actor = Users::actor(Role::SsgOfficer);
    $edition = Edition::factory()->real()->draft()->createOne();

    $activated = app(ActivateEditionAction::class)->execute($actor, $edition->id);

    expect($activated->status)->toBe(EditionStatus::Active);
    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'active', 'active_real_slot' => 1]);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'edition.updated',
        'actor_type' => 'user',
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $edition->id,
        'edition_id' => $edition->id,
        'before' => ['status' => 'draft'],
        'after' => ['status' => 'active'],
        'reason' => 'activated',
    ]]);
});

it('lets an SSG officer and a JPG admin activate an edition', function (Role $role): void {
    $edition = Edition::factory()->createOne();

    $activated = app(ActivateEditionAction::class)->execute(Users::actor($role), $edition->id);

    expect($activated->status)->toBe(EditionStatus::Active);
})->with([
    'ssg_officer' => Role::SsgOfficer,
    'jpg_admin' => Role::JpgAdmin,
]);

it('reactivates a closed real edition when no other real edition is active', function (): void {
    $edition = Edition::factory()->real()->closed()->createOne();

    $activated = app(ActivateEditionAction::class)->execute(Users::actor(Role::SsgOfficer), $edition->id);

    expect($activated->status)->toBe(EditionStatus::Active);
    expect(AuditLogReader::all()[0]['before'])->toBe(['status' => 'closed']);
});

it('answers an edition that is already active without a second audit row', function (): void {
    $edition = Edition::factory()->real()->active()->createOne();

    $activated = app(ActivateEditionAction::class)->execute(Users::actor(Role::SsgOfficer), $edition->id);

    expect($activated->status)->toBe(EditionStatus::Active)
        ->and(AuditLogReader::all())->toBe([]);
});

it('refuses a second active real edition with a version conflict and changes nothing', function (): void {
    $running = Edition::factory()->real()->active()->createOne(['name' => 'Intramurals 2026']);
    $next = Edition::factory()->real()->draft()->createOne();

    $attempt = fn (): mixed => app(ActivateEditionAction::class)->execute(Users::actor(Role::SsgOfficer), $next->id);

    $exception = Thrown::by($attempt, ActiveEditionExistsException::class);

    expect($exception->problemType())->toBe(ProblemType::VersionConflict)
        ->and($exception->problemType()->status())->toBe(409)
        ->and($exception->problemDetail())->toBe('The real edition "Intramurals 2026" is already active. Close it before activating another real edition.')
        ->and($exception->problemExtensions())->toBe(['active_edition_id' => $running->id]);
    assertDatabaseHas('editions', ['id' => $next->id, 'status' => 'draft']);
    assertDatabaseHas('editions', ['id' => $running->id, 'status' => 'active']);
    expect(AuditLogReader::all())->toBe([]);
});

it('allows a new real edition once the running one is closed', function (): void {
    $running = Edition::factory()->real()->active()->createOne();
    $next = Edition::factory()->real()->draft()->createOne();
    $actor = Users::actor(Role::SsgOfficer);

    DB::table('editions')->where('id', $running->id)->update(['status' => 'closed']);

    $activated = app(ActivateEditionAction::class)->execute($actor, $next->id);

    expect($activated->status)->toBe(EditionStatus::Active);
});

it('turns a lost activation race into the same version conflict through the unique backstop', function (): void {
    $next = Edition::factory()->real()->draft()->createOne();
    Edition::updating(function (): void {
        DB::table('editions')->insert([
            'name' => 'Won the race',
            'year' => 2026,
            'starts_on' => '2026-12-12',
            'ends_on' => '2026-12-19',
            'status' => 'active',
            'kind' => 'real',
            'release_delay_minutes' => 120,
        ]);
    });

    $attempt = fn (): mixed => app(ActivateEditionAction::class)->execute(Users::actor(Role::SsgOfficer), $next->id);

    $exception = Thrown::by($attempt, ActiveEditionExistsException::class);

    expect($exception->problemType())->toBe(ProblemType::VersionConflict);
    assertDatabaseHas('editions', ['id' => $next->id, 'status' => 'draft']);
    expect(AuditLogReader::all())->toBe([]);
});

it('activates rehearsal editions next to a running real edition and next to each other', function (): void {
    Edition::factory()->real()->active()->createOne();
    $first = Edition::factory()->rehearsal()->draft()->createOne();
    $second = Edition::factory()->rehearsal()->draft()->createOne();
    $actor = Users::actor(Role::JpgAdmin);

    app(ActivateEditionAction::class)->execute($actor, $first->id);
    app(ActivateEditionAction::class)->execute($actor, $second->id);

    expect(Edition::query()->where('status', 'active')->count())->toBe(3);
});

it('reports an unknown edition as not found without auditing', function (): void {
    $attempt = fn (): mixed => app(ActivateEditionAction::class)->execute(Users::actor(Role::SsgOfficer), 999);

    $exception = Thrown::by($attempt, EditionNotFoundException::class);

    expect($exception->problemType())->toBe(ProblemType::NotFound);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses roles that may not manage editions and audits the denied attempt against the edition', function (ActorData $actor): void {
    $edition = Edition::factory()->draft()->createOne();

    $attempt = fn (): mixed => app(ActivateEditionAction::class)->execute($actor, $edition->id);

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'draft']);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => $actor->kind->value,
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $edition->id,
        'edition_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'editions.manage: activate',
    ]]);
})->with([
    'coa_member' => fn (): ActorData => Users::actor(Role::CoaMember),
    'tvp_staff' => fn (): ActorData => Users::actor(Role::TvpStaff),
    'volunteer' => fn (): ActorData => Users::actor(Role::Volunteer),
    'judge' => fn (): ActorData => Users::judge(),
    'system' => ActorData::system(),
]);

it('rolls the activation back when the audit row cannot be written', function (): void {
    $edition = Edition::factory()->real()->draft()->createOne();
    $actor = Users::actor(Role::SsgOfficer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(ActivateEditionAction::class)->execute($actor, $edition->id);

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'draft']);
});
