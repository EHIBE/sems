<?php

declare(strict_types=1);

use App\Features\Editions\Actions\CreateRehearsalEditionAction;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Exceptions\InvalidEditionException;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\Inputs;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('creates a draft rehearsal edition and audits it', function (): void {
    $actor = Users::actor(Role::Organizer);

    $created = app(CreateRehearsalEditionAction::class)->execute($actor, Inputs::rehearsal())->edition;

    expect($created->kind)->toBe(EditionKind::Rehearsal)
        ->and($created->status)->toBe(EditionStatus::Draft)
        ->and($created->isRehearsal())->toBeTrue()
        ->and($created->releaseDelayMinutes)->toBe(0);
    assertDatabaseHas('editions', [
        'id' => $created->id,
        'name' => 'Training run',
        'kind' => 'rehearsal',
        'status' => 'draft',
        'starts_on' => '2026-11-28',
        'ends_on' => '2026-12-05',
        'active_real_slot' => null,
    ]);
    expect(CanonicalJson::of(AuditLogReader::all()))->toBe(CanonicalJson::of([[
        'action' => 'edition.updated',
        'actor_type' => 'user',
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $created->id,
        'edition_id' => $created->id,
        'before' => null,
        'after' => [
            'name' => 'Training run',
            'year' => 2026,
            'starts_on' => '2026-11-28',
            'ends_on' => '2026-12-05',
            'kind' => 'rehearsal',
            'status' => 'draft',
            'release_delay_minutes' => 0,
        ],
        'reason' => 'created',
    ]]));
});

it('lets an SSG officer and a JPG admin create a rehearsal edition', function (Role $role): void {
    $created = app(CreateRehearsalEditionAction::class)->execute(Users::actor($role), Inputs::rehearsal())->edition;

    assertDatabaseHas('editions', ['id' => $created->id, 'kind' => 'rehearsal']);
})->with([
    'organizer' => Role::Organizer,
    'admin' => Role::Admin,
]);

it('allows any number of rehearsal editions', function (): void {
    $actor = Users::actor(Role::Organizer);

    app(CreateRehearsalEditionAction::class)->execute($actor, Inputs::rehearsal(name: 'Run one'));
    app(CreateRehearsalEditionAction::class)->execute($actor, Inputs::rehearsal(name: 'Run two'));

    assertDatabaseCount('editions', 2);
});

it('applies the same edition rules as a normal save', function (): void {
    $attempt = fn (): mixed => app(CreateRehearsalEditionAction::class)->execute(
        Users::actor(Role::Organizer),
        Inputs::rehearsal(startsOn: '2026-12-05', endsOn: '2026-11-28'),
    );

    $exception = Thrown::by($attempt, InvalidEditionException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemExtensions())->toBe(['field' => 'ends_on']);
    assertDatabaseCount('editions', 0);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses roles that may not manage editions and audits exactly one denied attempt', function (ActorData $actor): void {
    $attempt = fn (): mixed => app(CreateRehearsalEditionAction::class)->execute($actor, Inputs::rehearsal());

    expect($attempt)->toThrow(ForbiddenException::class);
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
        'reason' => 'editions.manage: createRehearsal',
    ]]));
})->with([
    'tabulator' => fn (): ActorData => Users::actor(Role::Tabulator),
    'publication' => fn (): ActorData => Users::actor(Role::Publication),
    'volunteer' => fn (): ActorData => Users::actor(Role::Volunteer),
    'judge' => fn (): ActorData => Users::judge(),
    'system' => ActorData::system(),
]);
