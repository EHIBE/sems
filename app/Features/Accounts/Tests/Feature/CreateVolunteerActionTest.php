<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\CreateVolunteerAction;
use App\Features\Accounts\DTOs\NewVolunteerData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\assertDatabaseCount;

beforeEach(function (): void {
    Support::bindDepartments();
});

it('lets the ssg officer and the jpg administrator create a volunteer account', function (Role $role): void {
    $departmentId = Support::department('CHS');
    $actor = Support::userWithRole($role);

    $created = app(CreateVolunteerAction::class)->execute(
        $actor->toActorData(),
        new NewVolunteerData('Vic Reyes', 'Vic.Reyes', $departmentId),
    );

    $volunteer = User::query()->findOrFail($created->userId);

    expect($volunteer->role)->toBe(Role::Volunteer)
        ->and($volunteer->username)->toBe('vic.reyes')
        ->and($volunteer->name)->toBe('Vic Reyes')
        ->and($volunteer->email)->toBeNull()
        ->and($volunteer->department_id)->toBe($departmentId)
        ->and($volunteer->active)->toBeTrue()
        ->and($volunteer->must_change_password)->toBeTrue()
        ->and($created->username)->toBe('vic.reyes')
        ->and(Support::passwordMatches($volunteer, $created->initialPassword))->toBeTrue();
})->with([
    'ssg officer' => [Role::SsgOfficer],
    'jpg administrator' => [Role::JpgAdmin],
]);

it('creates a volunteer without a department', function (): void {
    $created = app(CreateVolunteerAction::class)->execute(
        Support::userWithRole(Role::SsgOfficer)->toActorData(),
        new NewVolunteerData('Vic Reyes', 'vic'),
    );

    expect(User::query()->findOrFail($created->userId)->department_id)->toBeNull();
});

it('lets another feature or a seeder create a volunteer as the system actor', function (): void {
    $created = app(CreateVolunteerAction::class)->execute(ActorData::system(), new NewVolunteerData('Rehearsal Rey', 'rehearsal.rey'));

    expect(User::query()->findOrFail($created->userId)->role)->toBe(Role::Volunteer)
        ->and(Support::audit('account.created')[0]['actor_type'])->toBe('system');
});

it('refuses the roles that may not manage volunteers and audits the denial', function (Role $role): void {
    $actor = Support::userWithRole($role);

    expect(fn () => app(CreateVolunteerAction::class)->execute($actor->toActorData(), new NewVolunteerData('Vic Reyes', 'vic')))
        ->toThrow(AuthorizationException::class);

    assertDatabaseCount('users', 1);
    expect(Support::audit('auth.denied'))->toHaveCount(1)
        ->and(Support::audit('auth.denied')[0]['actor_id'])->toBe($actor->id)
        ->and(Support::audit('auth.denied')[0]['reason'])->toBe('Denied accounts ability: createVolunteer');
})->with([
    'coa member' => [Role::CoaMember],
    'tvp staff' => [Role::TvpStaff],
    'volunteer' => [Role::Volunteer],
]);

it('rejects a department that does not exist', function (): void {
    $officer = Support::userWithRole(Role::SsgOfficer);

    try {
        app(CreateVolunteerAction::class)->execute($officer->toActorData(), new NewVolunteerData('Vic Reyes', 'vic', 999));
        $errors = [];
    } catch (ValidationException $validationException) {
        $errors = array_keys($validationException->errors());
    }

    expect($errors)->toBe(['department_id']);
    assertDatabaseCount('users', 1);
});

it('rejects invalid volunteer details', function (string $name, string $username, ?string $email, string $field): void {
    $officer = Support::userWithRole(Role::SsgOfficer);

    try {
        app(CreateVolunteerAction::class)->execute($officer->toActorData(), new NewVolunteerData($name, $username, null, $email));
        $errors = [];
    } catch (ValidationException $validationException) {
        $errors = array_keys($validationException->errors());
    }

    expect($errors)->toBe([$field]);
    assertDatabaseCount('users', 1);
})->with([
    'empty name' => ['', 'vic', null, 'name'],
    'username too short' => ['Vic Reyes', 'v', null, 'username'],
    'username with spaces' => ['Vic Reyes', 'vic reyes', null, 'username'],
    'malformed email' => ['Vic Reyes', 'vic', 'nope', 'email'],
]);

it('refuses a username already used by a staff account or a volunteer', function (): void {
    $officer = User::factory()->ssgOfficer()->create(['username' => 'ssg.lead']);
    User::factory()->volunteer()->create(['username' => 'vic']);

    foreach (['ssg.lead', 'VIC'] as $username) {
        expect(fn () => app(CreateVolunteerAction::class)->execute($officer->toActorData(), new NewVolunteerData('Another', $username)))
            ->toThrow(ValidationException::class);
    }

    assertDatabaseCount('users', 2);
});

it('stores an optional email only when one is given', function (): void {
    $officer = Support::userWithRole(Role::SsgOfficer)->toActorData();
    $action = app(CreateVolunteerAction::class);

    $withMail = $action->execute($officer, new NewVolunteerData('Vic Reyes', 'vic', null, ' Vic@Example.test '));
    $blankMail = $action->execute($officer, new NewVolunteerData('Dan Cruz', 'dan', null, '   '));

    expect(User::query()->findOrFail($withMail->userId)->email)->toBe('vic@example.test')
        ->and(User::query()->findOrFail($blankMail->userId)->email)->toBeNull();
});

it('writes one audit row without any password', function (): void {
    $departmentId = Support::department();
    $officer = Support::userWithRole(Role::SsgOfficer);

    $created = app(CreateVolunteerAction::class)->execute($officer->toActorData(), new NewVolunteerData('Vic Reyes', 'vic', $departmentId));

    $rows = Support::audit('account.created');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($officer->id)
        ->and($rows[0]['subject_id'])->toBe($created->userId)
        ->and(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['username' => 'vic', 'role' => 'volunteer', 'department_id' => $departmentId, 'active' => true]))
        ->and(Support::everythingAudited())->not->toContain($created->initialPassword);
});
