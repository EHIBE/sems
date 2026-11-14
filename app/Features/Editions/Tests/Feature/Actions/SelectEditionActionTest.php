<?php

declare(strict_types=1);

use App\Features\Editions\Actions\SelectEditionAction;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Contracts\Session\Session;
use Tests\Support\Thrown;

it('stores the selected edition id in the session', function (Role $role): void {
    $edition = Edition::factory()->rehearsal()->createOne();

    app(SelectEditionAction::class)->execute(Users::actor($role), $edition->id);

    expect(app(Session::class)->get('sems.edition_id'))->toBe($edition->id);
})->with([
    'organizer' => Role::Organizer,
    'admin' => Role::Admin,
]);

it('replaces an earlier selection and clears it when given no edition', function (): void {
    $actor = Users::actor(Role::Organizer);
    $first = Edition::factory()->rehearsal()->createOne();
    $second = Edition::factory()->rehearsal()->createOne();
    $action = app(SelectEditionAction::class);

    $action->execute($actor, $first->id);
    $action->execute($actor, $second->id);

    expect(app(Session::class)->get('sems.edition_id'))->toBe($second->id);

    $action->execute($actor, null);

    expect(app(Session::class)->has('sems.edition_id'))->toBeFalse();
});

it('does not audit a selection, because it changes no stored data', function (): void {
    $edition = Edition::factory()->createOne();

    app(SelectEditionAction::class)->execute(Users::actor(Role::Organizer), $edition->id);

    expect(AuditLogReader::all())->toBe([]);
});

it('refuses an edition that does not exist and keeps the earlier selection', function (): void {
    $actor = Users::actor(Role::Organizer);
    $edition = Edition::factory()->createOne();
    $action = app(SelectEditionAction::class);
    $action->execute($actor, $edition->id);

    $attempt = function () use ($action, $actor, $edition): void {
        $action->execute($actor, $edition->id + 1);
    };

    $exception = Thrown::by($attempt, EditionNotFoundException::class);

    expect($exception->problemType())->toBe(ProblemType::NotFound)
        ->and(app(Session::class)->get('sems.edition_id'))->toBe($edition->id);
});

it('refuses anyone but an SSG officer or a JPG admin, audits the denial and leaves the session alone', function (ActorData $actor): void {
    $edition = Edition::factory()->createOne();

    $attempt = function () use ($actor, $edition): void {
        app(SelectEditionAction::class)->execute($actor, $edition->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class)
        ->and(app(Session::class)->has('sems.edition_id'))->toBeFalse();
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => $actor->kind->value,
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $edition->id,
        'edition_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'editions.manage: select',
    ]]);
})->with([
    'tabulator' => fn (): ActorData => Users::actor(Role::Tabulator),
    'publication' => fn (): ActorData => Users::actor(Role::Publication),
    'volunteer' => fn (): ActorData => Users::actor(Role::Volunteer),
    'judge' => fn (): ActorData => Users::judge(),
    'system' => ActorData::system(),
]);

it('refuses to clear the selection for a role outside the policy', function (): void {
    $edition = Edition::factory()->createOne();
    app(SelectEditionAction::class)->execute(Users::actor(Role::Organizer), $edition->id);

    $attempt = function (): void {
        app(SelectEditionAction::class)->execute(Users::actor(Role::Tabulator), null);
    };

    expect($attempt)->toThrow(ForbiddenException::class)
        ->and(app(Session::class)->get('sems.edition_id'))->toBe($edition->id);
});
