<?php

declare(strict_types=1);

use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\IdempotencyKey;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\Gate;

dataset('submission abilities', [
    'view any' => [ResultVersion::class, 'viewAny', 'admin,organizer,tabulator,publication'],
    'view own results' => [ResultVersion::class, 'viewOwn', 'volunteer'],
    'view event' => [ResultVersion::class, 'viewEvent', 'volunteer'],
    'submit' => [ResultVersion::class, 'submit', 'volunteer'],
    'edit' => [ResultVersion::class, 'edit', 'volunteer'],
    'transition' => [ResultVersion::class, 'transition', 'tabulator'],
    'revise' => [ResultVersion::class, 'revise', 'tabulator'],
    'mark published' => [ResultVersion::class, 'markPublished', ''],
    'create' => [ResultVersion::class, 'create', ''],
    'update' => [ResultVersion::class, 'update', ''],
    'delete' => [ResultVersion::class, 'delete', ''],
    'delete any' => [ResultVersion::class, 'deleteAny', ''],
    'view an attachment' => [Attachment::class, 'view', 'admin,organizer,tabulator,publication,volunteer'],
    'attach a photo' => [Attachment::class, 'attach', 'volunteer'],
    'report a forfeit' => [ForfeitReport::class, 'report', 'volunteer'],
    'attach a forfeit photo' => [ForfeitReport::class, 'attach', 'volunteer'],
    'resolve a forfeit' => [ForfeitReport::class, 'resolve', 'tabulator'],
    'prune idempotency keys' => [IdempotencyKey::class, 'prune', ''],
]);

it('grants each ability to exactly the roles the matrix names', function (string $model, string $ability, string $allowed): void {
    $roles = explode(',', $allowed);
    $roles = in_array('admin', $roles, true) ? [...$roles, 'super_admin'] : $roles;

    foreach (Role::cases() as $role) {
        $actor = SubmissionsWorld::user($role);

        expect(Gate::forUser($actor)->allows($ability, $model))->toBe(in_array($role->value, $roles, true), "{$ability} for {$role->value}");
    }
})->with('submission abilities');

it('lets the system do what the pipeline needs and nothing a person does', function (string $ability, bool $allowed): void {
    $system = ActorData::system();

    expect(Gate::forUser($system)->allows($ability, ResultVersion::class))->toBe($allowed);
})->with([
    'submit' => ['submit', true],
    'transition' => ['transition', true],
    'revise' => ['revise', true],
    'mark published' => ['markPublished', true],
    'edit' => ['edit', false],
    'view own results' => ['viewOwn', false],
    'view any' => ['viewAny', false],
]);

it('lets the system resolve forfeits and prune keys but not attach photos', function (): void {
    $system = ActorData::system();

    expect(Gate::forUser($system)->allows('resolve', ForfeitReport::class))->toBeTrue()
        ->and(Gate::forUser($system)->allows('prune', IdempotencyKey::class))->toBeTrue()
        ->and(Gate::forUser($system)->allows('attach', Attachment::class))->toBeFalse()
        ->and(Gate::forUser($system)->allows('report', ForfeitReport::class))->toBeFalse();
});

it('gives a judge nothing', function (string $ability, string $model): void {
    $judge = new ActorData(ActorKind::Judge, 4, null, 'Judge');

    expect(Gate::forUser($judge)->allows($ability, $model))->toBeFalse();
})->with([
    ['submit', ResultVersion::class],
    ['viewAny', ResultVersion::class],
    ['view', Attachment::class],
    ['report', ForfeitReport::class],
]);

it('lets a volunteer view only the versions they created and staff view all', function (): void {
    $volunteer = SubmissionsWorld::volunteer();
    $other = SubmissionsWorld::volunteer();
    $mine = ResultVersionFactory::new()->byUser((int) $volunteer->id)->createOne();
    $theirs = ResultVersionFactory::new()->byUser((int) $other->id)->createOne();
    $system = ResultVersionFactory::new()->bySystem()->createOne();

    expect(Gate::forUser($volunteer)->allows('view', $mine))->toBeTrue()
        ->and(Gate::forUser($volunteer)->allows('view', $theirs))->toBeFalse()
        ->and(Gate::forUser($volunteer)->allows('view', $system))->toBeFalse();

    foreach ([Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication] as $role) {
        expect(Gate::forUser(SubmissionsWorld::user($role))->allows('view', $theirs))->toBeTrue();
    }
});
