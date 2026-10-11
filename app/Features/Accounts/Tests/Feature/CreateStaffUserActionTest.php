<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\CreateStaffUserAction;
use App\Features\Accounts\DTOs\NewStaffUserData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('lets a jpg administrator create a staff account for every staff role', function (Role $role): void {
    $admin = Support::userWithRole(Role::JpgAdmin);

    $created = app(CreateStaffUserAction::class)->execute(
        $admin->toActorData(),
        Support::newStaff($role, 'staff.'.$role->value, $role->value.'@example.test'),
    );

    $user = User::query()->findOrFail($created->userId);

    expect($user->role)->toBe($role)
        ->and($user->username)->toBe('staff.'.$role->value)
        ->and($user->email)->toBe($role->value.'@example.test')
        ->and($user->active)->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->department_id)->toBeNull()
        ->and($created->username)->toBe($user->username)
        ->and(Support::passwordMatches($user, $created->initialPassword))->toBeTrue();
})->with([
    'jpg administrator' => [Role::JpgAdmin],
    'ssg officer' => [Role::SsgOfficer],
    'coa member' => [Role::CoaMember],
    'tvp staff' => [Role::TvpStaff],
]);

it('generates a different password that meets the production password rule each time', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin)->toActorData();
    $action = app(CreateStaffUserAction::class);
    $rule = Password::min(12)->mixedCase()->letters()->numbers()->symbols();

    $first = $action->execute($admin, Support::newStaff(username: 'one.one', email: 'one@example.test'));
    $second = $action->execute($admin, Support::newStaff(username: 'two.two', email: 'two@example.test'));

    expect($first->initialPassword)->not->toBe($second->initialPassword);

    foreach ([$first, $second] as $created) {
        expect(validator(['password' => $created->initialPassword], ['password' => [$rule]])->passes())->toBeTrue();
    }
});

it('lets the console bootstrap the first administrator as the system actor', function (): void {
    $created = app(CreateStaffUserAction::class)->execute(
        ActorData::system(),
        Support::newStaff(Role::JpgAdmin, 'first.admin', 'first@example.test'),
    );

    assertDatabaseHas('users', ['id' => $created->userId, 'role' => 'jpg_admin']);
    expect(Support::audit('account.created')[0]['actor_type'])->toBe('system');
});

it('refuses every role except the jpg administrator and audits the denial', function (Role $role): void {
    $actor = Support::userWithRole($role);

    expect(fn () => app(CreateStaffUserAction::class)->execute($actor->toActorData(), Support::newStaff()))
        ->toThrow(AuthorizationException::class);

    assertDatabaseCount('users', 1);

    $denied = Support::audit('auth.denied');

    expect($denied)->toHaveCount(1)
        ->and($denied[0]['actor_id'])->toBe($actor->id)
        ->and($denied[0]['reason'])->toBe('Denied accounts ability: createStaff')
        ->and(Support::audit('account.created'))->toBe([]);
})->with([
    'ssg officer' => [Role::SsgOfficer],
    'coa member' => [Role::CoaMember],
    'tvp staff' => [Role::TvpStaff],
    'volunteer' => [Role::Volunteer],
]);

it('refuses a judge actor', function (): void {
    $judge = new ActorData(ActorKind::Judge, 1, null, 'Judge Reyes');

    expect(fn () => app(CreateStaffUserAction::class)->execute($judge, Support::newStaff()))
        ->toThrow(AuthorizationException::class);

    assertDatabaseCount('users', 0);
});

it('refuses the volunteer role for a staff account', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);

    expect(fn () => app(CreateStaffUserAction::class)->execute($admin->toActorData(), Support::newStaff(Role::Volunteer)))
        ->toThrow(ValidationException::class);

    assertDatabaseCount('users', 1);
});

it('rejects invalid staff details', function (string $name, string $username, string $email, string $field): void {
    $admin = Support::userWithRole(Role::JpgAdmin);

    try {
        app(CreateStaffUserAction::class)->execute($admin->toActorData(), new NewStaffUserData($name, $username, $email, Role::CoaMember));
        $errors = [];
    } catch (ValidationException $validationException) {
        $errors = array_keys($validationException->errors());
    }

    expect($errors)->toBe([$field])
        ->and(Support::audit('account.created'))->toBe([]);
    assertDatabaseCount('users', 1);
})->with([
    'empty name' => ['  ', 'coa.one', 'coa@example.test', 'name'],
    'name too long' => [str_repeat('n', 256), 'coa.one', 'coa@example.test', 'name'],
    'username too short' => ['Coa One', 'ab', 'coa@example.test', 'username'],
    'username with spaces' => ['Coa One', 'coa one', 'coa@example.test', 'username'],
    'username with markup' => ['Coa One', 'coa<script>', 'coa@example.test', 'username'],
    'empty email' => ['Coa One', 'coa.one', '', 'email'],
    'malformed email' => ['Coa One', 'coa.one', 'not-an-email', 'email'],
]);

it('treats a username and email that differ only by case as the same', function (string $username, string $email, string $field): void {
    $admin = User::factory()->jpgAdmin()->create(['username' => 'admin', 'email' => 'admin@example.test']);

    try {
        app(CreateStaffUserAction::class)->execute($admin->toActorData(), Support::newStaff(Role::CoaMember, $username, $email));
        $errors = [];
    } catch (ValidationException $validationException) {
        $errors = array_keys($validationException->errors());
    }

    expect($errors)->toBe([$field]);
    assertDatabaseCount('users', 1);
})->with([
    'username' => ['Admin', 'other@example.test', 'username'],
    'email' => ['someone', 'ADMIN@example.test', 'email'],
]);

it('stores the username and email in their normalised form', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);

    $created = app(CreateStaffUserAction::class)->execute(
        $admin->toActorData(),
        Support::newStaff(Role::TvpStaff, '  TVP.Lead ', ' Lead@Example.TEST '),
    );

    $user = User::query()->findOrFail($created->userId);

    expect($user->username)->toBe('tvp.lead')
        ->and($user->email)->toBe('lead@example.test');
});

it('writes one audit row without any password and links it to the new account', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);

    $created = app(CreateStaffUserAction::class)->execute($admin->toActorData(), Support::newStaff());

    $rows = Support::audit('account.created');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_type'])->toBe('user')
        ->and($rows[0]['actor_id'])->toBe($admin->id)
        ->and($rows[0]['subject_type'])->toBe('user')
        ->and($rows[0]['subject_id'])->toBe($created->userId)
        ->and(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['username' => 'coa.one', 'role' => 'coa_member', 'active' => true]))
        ->and(Support::everythingAudited())->not->toContain($created->initialPassword);
});

it('creates no account when the audit row cannot be written', function (): void {
    $admin = Support::userWithRole(Role::JpgAdmin);

    app()->instance(AuditRecorder::class, new class implements AuditRecorder
    {
        public function execute(AuditEntryData $entry): void
        {
            throw new RuntimeException('audit store is down');
        }
    });

    expect(fn () => app(CreateStaffUserAction::class)->execute($admin->toActorData(), Support::newStaff()))
        ->toThrow(RuntimeException::class, 'audit store is down');

    assertDatabaseCount('users', 1);
});
