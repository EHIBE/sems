<?php

declare(strict_types=1);

use App\Features\Editions\Actions\SaveEditionAction;
use App\Features\Editions\DTOs\SaveEditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Exceptions\InvalidEditionException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\FailingAuditRecorder;
use App\Features\Editions\Tests\Support\Inputs;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('creates a real edition as a draft and audits the new values', function (): void {
    $actor = Users::actor(Role::SsgOfficer);

    $saved = app(SaveEditionAction::class)->execute($actor, Inputs::edition());

    expect($saved->name)->toBe('Intramurals 2026')
        ->and($saved->year)->toBe(2026)
        ->and($saved->status)->toBe(EditionStatus::Draft)
        ->and($saved->kind)->toBe(EditionKind::Real)
        ->and($saved->releaseDelayMinutes)->toBe(120)
        ->and($saved->startsOn->toDateString())->toBe('2026-12-12')
        ->and($saved->endsOn->toDateString())->toBe('2026-12-19');

    assertDatabaseHas('editions', [
        'id' => $saved->id,
        'name' => 'Intramurals 2026',
        'year' => 2026,
        'starts_on' => '2026-12-12',
        'ends_on' => '2026-12-19',
        'status' => 'draft',
        'kind' => 'real',
        'release_delay_minutes' => 120,
    ]);

    expect(CanonicalJson::of(AuditLogReader::all()))->toBe(CanonicalJson::of([[
        'action' => 'edition.updated',
        'actor_type' => 'user',
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $saved->id,
        'edition_id' => $saved->id,
        'before' => null,
        'after' => [
            'name' => 'Intramurals 2026',
            'year' => 2026,
            'starts_on' => '2026-12-12',
            'ends_on' => '2026-12-19',
            'kind' => 'real',
            'status' => 'draft',
            'release_delay_minutes' => 120,
        ],
        'reason' => 'created',
    ]]));
});

it('creates a rehearsal edition when the input says so', function (): void {
    $saved = app(SaveEditionAction::class)->execute(
        Users::actor(Role::JpgAdmin),
        Inputs::edition(kind: EditionKind::Rehearsal),
    );

    expect($saved->kind)->toBe(EditionKind::Rehearsal)
        ->and($saved->isRehearsal())->toBeTrue();
});

it('lets an SSG officer and a JPG admin save an edition', function (Role $role): void {
    $saved = app(SaveEditionAction::class)->execute(Users::actor($role), Inputs::edition());

    assertDatabaseHas('editions', ['id' => $saved->id, 'name' => 'Intramurals 2026']);
})->with([
    'ssg_officer' => Role::SsgOfficer,
    'jpg_admin' => Role::JpgAdmin,
]);

it('stores the edition name without surrounding blanks', function (): void {
    $saved = app(SaveEditionAction::class)->execute(Users::actor(Role::SsgOfficer), Inputs::edition(name: "  Intramurals 2026\t"));

    expect($saved->name)->toBe('Intramurals 2026');
});

it('updates an edition and audits only the changed fields with their previous values', function (): void {
    $actor = Users::actor(Role::SsgOfficer);
    $edition = Edition::factory()->active()->createOne();

    $saved = app(SaveEditionAction::class)->execute($actor, Inputs::edition(
        id: $edition->id,
        name: 'NDDU Intramurals 2026',
        endsOn: '2026-12-20',
        releaseDelayMinutes: 90,
    ));

    expect($saved->name)->toBe('NDDU Intramurals 2026')
        ->and($saved->releaseDelayMinutes)->toBe(90)
        ->and($saved->status)->toBe(EditionStatus::Active);

    expect(CanonicalJson::of(AuditLogReader::all()))->toBe(CanonicalJson::of([[
        'action' => 'edition.updated',
        'actor_type' => 'user',
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $edition->id,
        'edition_id' => $edition->id,
        'before' => [
            'name' => $edition->name,
            'ends_on' => '2026-12-19',
            'release_delay_minutes' => 120,
        ],
        'after' => [
            'name' => 'NDDU Intramurals 2026',
            'ends_on' => '2026-12-20',
            'release_delay_minutes' => 90,
        ],
        'reason' => 'updated',
    ]]));
});

it('writes nothing and audits nothing when the input equals the stored values', function (): void {
    $edition = Edition::factory()->createOne(['name' => 'Intramurals 2026']);

    $saved = app(SaveEditionAction::class)->execute(Users::actor(Role::SsgOfficer), Inputs::edition(id: $edition->id));

    expect($saved->id)->toBe($edition->id)
        ->and(AuditLogReader::all())->toBe([]);
});

it('keeps the status of an edition when its settings are saved', function (EditionStatus $status): void {
    $edition = Edition::factory()->createOne(['status' => $status]);

    app(SaveEditionAction::class)->execute(Users::actor(Role::SsgOfficer), Inputs::edition(id: $edition->id, name: 'Renamed'));

    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => $status->value, 'name' => 'Renamed']);
})->with([
    'draft' => EditionStatus::Draft,
    'active' => EditionStatus::Active,
    'closed' => EditionStatus::Closed,
]);

it('accepts the boundary values of the release delay', function (int $minutes): void {
    $saved = app(SaveEditionAction::class)->execute(Users::actor(Role::SsgOfficer), Inputs::edition(releaseDelayMinutes: $minutes));

    expect($saved->releaseDelayMinutes)->toBe($minutes);
})->with([
    'no delay' => 0,
    'largest stored delay' => 65535,
]);

it('rejects input that breaks a rule, names the field and writes nothing', function (Closure $input, string $field, string $detail): void {
    /** @var SaveEditionData $data */
    $data = $input();

    $attempt = fn (): mixed => app(SaveEditionAction::class)->execute(Users::actor(Role::SsgOfficer), $data);

    $exception = Thrown::by($attempt, InvalidEditionException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe($detail)
        ->and($exception->problemExtensions())->toBe(['field' => $field]);
    assertDatabaseCount('editions', 0);
    expect(AuditLogReader::all())->toBe([]);
})->with([
    'blank name' => [fn (): SaveEditionData => Inputs::edition(name: "  \t "), 'name', 'The edition name is required.'],
    'name above 255 characters' => [fn (): SaveEditionData => Inputs::edition(name: str_repeat('a', 256)), 'name', 'The edition name may not be longer than 255 characters.'],
    'year with three digits' => [fn (): SaveEditionData => Inputs::edition(year: 999), 'year', 'The edition year must be a four-digit year.'],
    'year with five digits' => [fn (): SaveEditionData => Inputs::edition(year: 10000), 'year', 'The edition year must be a four-digit year.'],
    'end before start' => [fn (): SaveEditionData => Inputs::edition(startsOn: '2026-12-12', endsOn: '2026-12-11'), 'ends_on', 'The edition cannot end before it starts.'],
    'negative release delay' => [fn (): SaveEditionData => Inputs::edition(releaseDelayMinutes: -1), 'release_delay_minutes', 'The release delay must be between 0 and 65535 minutes.'],
    'release delay above the stored range' => [fn (): SaveEditionData => Inputs::edition(releaseDelayMinutes: 65536), 'release_delay_minutes', 'The release delay must be between 0 and 65535 minutes.'],
]);

it('accepts a one-day edition and a name of exactly 255 characters', function (): void {
    $saved = app(SaveEditionAction::class)->execute(
        Users::actor(Role::SsgOfficer),
        Inputs::edition(name: str_repeat('a', 255), startsOn: '2026-12-12', endsOn: '2026-12-12'),
    );

    expect(mb_strlen($saved->name))->toBe(255)
        ->and($saved->startsOn->toDateString())->toBe($saved->endsOn->toDateString());
});

it('refuses to change the kind of an existing edition', function (EditionKind $stored, EditionKind $requested): void {
    $edition = Edition::factory()->createOne(['kind' => $stored]);

    $attempt = fn (): mixed => app(SaveEditionAction::class)->execute(
        Users::actor(Role::SsgOfficer),
        Inputs::edition(id: $edition->id, name: 'Renamed', kind: $requested),
    );

    $exception = Thrown::by($attempt, InvalidEditionException::class);

    expect($exception->problemExtensions())->toBe(['field' => 'kind']);
    assertDatabaseHas('editions', ['id' => $edition->id, 'kind' => $stored->value, 'name' => $edition->name]);
    expect(AuditLogReader::all())->toBe([]);
})->with([
    'real to rehearsal' => [EditionKind::Real, EditionKind::Rehearsal],
    'rehearsal to real' => [EditionKind::Rehearsal, EditionKind::Real],
]);

it('reports an unknown edition as not found without auditing', function (): void {
    $attempt = fn (): mixed => app(SaveEditionAction::class)->execute(Users::actor(Role::SsgOfficer), Inputs::edition(id: 999));

    $exception = Thrown::by($attempt, EditionNotFoundException::class);

    expect($exception->problemType())->toBe(ProblemType::NotFound)
        ->and($exception->problemExtensions())->toBe(['edition_id' => 999]);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses roles that may not manage editions and audits the denied attempt', function (ActorData $actor): void {
    $attempt = fn (): mixed => app(SaveEditionAction::class)->execute($actor, Inputs::edition());

    $exception = Thrown::by($attempt, ForbiddenException::class);

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    assertDatabaseCount('editions', 0);
    expect(CanonicalJson::of(AuditLogReader::all()))->toBe(CanonicalJson::of([[
        'action' => 'auth.denied',
        'actor_type' => $actor->kind->value,
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => null,
        'edition_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'editions.manage: create',
    ]]));
})->with([
    'coa_member' => fn (): ActorData => Users::actor(Role::CoaMember),
    'tvp_staff' => fn (): ActorData => Users::actor(Role::TvpStaff),
    'volunteer' => fn (): ActorData => Users::actor(Role::Volunteer),
    'judge' => fn (): ActorData => Users::judge(),
    'system' => ActorData::system(),
]);

it('refuses an update by a role outside the policy, keeps the stored values and audits the denial against the edition', function (): void {
    $edition = Edition::factory()->createOne(['name' => 'Original']);
    $actor = Users::actor(Role::CoaMember);

    $attempt = fn (): mixed => app(SaveEditionAction::class)->execute($actor, Inputs::edition(id: $edition->id, name: 'Forged'));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseHas('editions', ['id' => $edition->id, 'name' => 'Original']);
    expect(CanonicalJson::of(AuditLogReader::all()))->toBe(CanonicalJson::of([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $edition->id,
        'edition_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'editions.manage: update',
    ]]));
});

it('rolls the new edition back when the audit row cannot be written', function (): void {
    $actor = Users::actor(Role::SsgOfficer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveEditionAction::class)->execute($actor, Inputs::edition());

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('editions', 0);
});

it('rolls an update back when the audit row cannot be written', function (): void {
    $edition = Edition::factory()->createOne(['name' => 'Original']);
    $actor = Users::actor(Role::SsgOfficer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveEditionAction::class)->execute($actor, Inputs::edition(id: $edition->id, name: 'Changed'));

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseHas('editions', ['id' => $edition->id, 'name' => 'Original']);
});
