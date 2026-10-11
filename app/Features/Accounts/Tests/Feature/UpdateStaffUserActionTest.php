<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\UpdateStaffUserAction;
use App\Features\Accounts\DTOs\UpdateStaffUserData;
use App\Features\Accounts\Exceptions\ForbiddenAccountOperationException;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\assertDatabaseHas;

it('lets a jpg administrator edit the name, email and role of a staff account', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $staff = User::factory()->coaMember()->create(['name' => 'Old Name', 'email' => 'old@example.test']);

    app(UpdateStaffUserAction::class)->execute(
        $admin->toActorData(),
        new UpdateStaffUserData($staff->id, ' New Name ', 'New@Example.test', Role::TvpStaff),
    );

    assertDatabaseHas('users', ['id' => $staff->id, 'name' => 'New Name', 'email' => 'new@example.test', 'role' => 'tvp_staff']);
});

it('records the changed fields before and after', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $staff = User::factory()->coaMember()->create(['name' => 'Old Name', 'email' => 'old@example.test']);

    app(UpdateStaffUserAction::class)->execute($admin->toActorData(), new UpdateStaffUserData($staff->id, 'Old Name', 'old@example.test', Role::SsgOfficer));

    $rows = Support::audit('account.updated');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($admin->id)
        ->and($rows[0]['subject_id'])->toBe($staff->id)
        ->and(CanonicalJson::of($rows[0]['before']))->toBe(CanonicalJson::of(['name' => 'Old Name', 'email' => 'old@example.test', 'role' => 'coa_member']))
        ->and(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['name' => 'Old Name', 'email' => 'old@example.test', 'role' => 'ssg_officer']));
});

it('ends the sessions and tokens of an account whose role changes', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $staff = User::factory()->coaMember()->create();
    Support::startSession($staff);
    Support::token($staff);

    app(UpdateStaffUserAction::class)->execute($admin->toActorData(), new UpdateStaffUserData($staff->id, $staff->name, (string) $staff->email, Role::TvpStaff));

    expect(Support::sessionCount($staff))->toBe(0)
        ->and($staff->tokens()->count())->toBe(0);
});

it('keeps the sessions of an account whose role stays the same', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $staff = User::factory()->coaMember()->create();
    Support::startSession($staff);

    app(UpdateStaffUserAction::class)->execute($admin->toActorData(), new UpdateStaffUserData($staff->id, 'Renamed', (string) $staff->email, Role::CoaMember));

    expect(Support::sessionCount($staff))->toBe(1);
});

it('writes nothing when nothing changes', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $staff = User::factory()->coaMember()->create();

    app(UpdateStaffUserAction::class)->execute($admin->toActorData(), new UpdateStaffUserData($staff->id, $staff->name, (string) $staff->email, Role::CoaMember));

    expect(Support::audit('account.updated'))->toBe([]);
});

it('lets an administrator rename themself but not change their own role', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $action = app(UpdateStaffUserAction::class);

    $action->execute($admin->toActorData(), new UpdateStaffUserData($admin->id, 'Renamed Admin', (string) $admin->email, Role::JpgAdmin));

    expect(fn () => $action->execute($admin->toActorData(), new UpdateStaffUserData($admin->id, 'Renamed Admin', (string) $admin->email, Role::CoaMember)))
        ->toThrow(ForbiddenAccountOperationException::class, 'You cannot change your own role.');

    expect($admin->refresh()->role)->toBe(Role::JpgAdmin)
        ->and($admin->name)->toBe('Renamed Admin');
});

it('refuses every other role and audits the denial', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $staff = User::factory()->coaMember()->create();

    expect(fn () => app(UpdateStaffUserAction::class)->execute($actor->toActorData(), new UpdateStaffUserData($staff->id, 'Hacked', (string) $staff->email, Role::JpgAdmin)))
        ->toThrow(AuthorizationException::class);

    expect($staff->refresh()->role)->toBe(Role::CoaMember)
        ->and(Support::audit('auth.denied'))->toHaveCount(1)
        ->and(Support::audit('auth.denied')[0]['subject_id'])->toBe($staff->id);
})->with([
    'ssg officer' => [Role::SsgOfficer],
    'coa member' => [Role::CoaMember],
    'tvp staff' => [Role::TvpStaff],
    'volunteer' => [Role::Volunteer],
]);

it('does not find a volunteer through the staff action', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $volunteer = User::factory()->volunteer()->create();

    expect(fn () => app(UpdateStaffUserAction::class)->execute($admin->toActorData(), new UpdateStaffUserData($volunteer->id, 'Name', 'v@example.test', Role::CoaMember)))
        ->toThrow(ModelNotFoundException::class);

    expect($volunteer->refresh()->role)->toBe(Role::Volunteer);
});

it('refuses the volunteer role for a staff account', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $staff = User::factory()->coaMember()->create();

    expect(fn () => app(UpdateStaffUserAction::class)->execute($admin->toActorData(), new UpdateStaffUserData($staff->id, 'Name', (string) $staff->email, Role::Volunteer)))
        ->toThrow(ValidationException::class);

    expect($staff->refresh()->role)->toBe(Role::CoaMember);
});

it('rejects an email used by another account but accepts the own email', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $other = User::factory()->tvpStaff()->create(['email' => 'taken@example.test']);
    $staff = User::factory()->coaMember()->create(['email' => 'mine@example.test']);
    $action = app(UpdateStaffUserAction::class);

    expect(fn () => $action->execute($admin->toActorData(), new UpdateStaffUserData($staff->id, 'Name', 'Taken@example.test', Role::CoaMember)))
        ->toThrow(ValidationException::class);

    $action->execute($admin->toActorData(), new UpdateStaffUserData($staff->id, 'Name', 'MINE@example.test', Role::CoaMember));

    expect($other->refresh()->email)->toBe('taken@example.test')
        ->and($staff->refresh()->name)->toBe('Name');
});

it('rejects invalid names and emails', function (string $name, string $email, string $field): void {
    $admin = Support::userWithRole(Role::JpgAdmin);
    $staff = User::factory()->coaMember()->create();

    try {
        app(UpdateStaffUserAction::class)->execute($admin->toActorData(), new UpdateStaffUserData($staff->id, $name, $email, Role::CoaMember));
        $errors = [];
    } catch (ValidationException $validationException) {
        $errors = array_keys($validationException->errors());
    }

    expect($errors)->toBe([$field]);
})->with([
    'empty name' => ['', 'coa@example.test', 'name'],
    'empty email' => ['Name', '', 'email'],
    'malformed email' => ['Name', 'nope', 'email'],
]);
