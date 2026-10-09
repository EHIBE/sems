<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\UpdateVolunteerAction;
use App\Features\Accounts\DTOs\UpdateVolunteerData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    Support::bindDepartments();
});

it('lets the ssg officer and the jpg administrator edit a volunteer', function (Role $role): void {
    $departmentId = Support::department('SHS');
    $actor = Support::userWithRole($role);
    $volunteer = User::factory()->volunteer()->create(['name' => 'Old Name', 'username' => 'old.name']);

    app(UpdateVolunteerAction::class)->execute($actor->toActorData(), new UpdateVolunteerData($volunteer->id, ' New Name ', 'New.Name', $departmentId));

    assertDatabaseHas('users', ['id' => $volunteer->id, 'name' => 'New Name', 'username' => 'new.name', 'department_id' => $departmentId]);
})->with([
    'ssg officer' => [Role::SsgOfficer],
    'jpg administrator' => [Role::JpgAdmin],
]);

it('records the changed fields before and after', function (): void {
    $departmentId = Support::department('SHS');
    $officer = Support::userWithRole(Role::SsgOfficer);
    $volunteer = User::factory()->volunteer()->create(['name' => 'Vic', 'username' => 'vic']);

    app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, 'Vic', 'vic', $departmentId));

    $rows = Support::audit('account.updated');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($officer->id)
        ->and($rows[0]['before'])->toBe(['name' => 'Vic', 'username' => 'vic', 'department_id' => null])
        ->and($rows[0]['after'])->toBe(['name' => 'Vic', 'username' => 'vic', 'department_id' => $departmentId]);
});

it('keeps the sign-in of a volunteer whose details change', function (): void {
    $officer = Support::userWithRole(Role::SsgOfficer);
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);
    $token = Support::token($volunteer);

    app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, 'Vic Reyes', 'vic.reyes', null));

    Support::get('/api/v1/me', $token)->assertOk()->assertJsonPath('username', 'vic.reyes');
});

it('can remove the department of a volunteer', function (): void {
    $departmentId = Support::department();
    $officer = Support::userWithRole(Role::SsgOfficer);
    $volunteer = User::factory()->volunteer()->inDepartment($departmentId)->create();

    app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, $volunteer->name, $volunteer->username, null));

    expect($volunteer->refresh()->department_id)->toBeNull();
});

it('writes nothing when nothing changes', function (): void {
    $officer = Support::userWithRole(Role::SsgOfficer);
    $volunteer = User::factory()->volunteer()->create();

    app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, $volunteer->name, $volunteer->username, null));

    expect(Support::audit('account.updated'))->toBe([]);
});

it('refuses the roles that may not manage volunteers and audits the denial', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $volunteer = User::factory()->volunteer()->create(['name' => 'Vic']);

    expect(fn () => app(UpdateVolunteerAction::class)->execute($actor->toActorData(), new UpdateVolunteerData($volunteer->id, 'Hacked', $volunteer->username, null)))
        ->toThrow(AuthorizationException::class);

    expect($volunteer->refresh()->name)->toBe('Vic')
        ->and(Support::audit('auth.denied'))->toHaveCount(1);
})->with([
    'coa member' => [Role::CoaMember],
    'tvp staff' => [Role::TvpStaff],
    'volunteer' => [Role::Volunteer],
]);

it('does not find a staff account through the volunteer action', function (): void {
    $officer = Support::userWithRole(Role::SsgOfficer);
    $staff = User::factory()->coaMember()->create();

    expect(fn () => app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($staff->id, 'Name', 'coa.x', null)))
        ->toThrow(ModelNotFoundException::class);
});

it('rejects a department that does not exist, a taken username and a bad name', function (UpdateVolunteerData $data, string $field): void {
    $officer = User::factory()->ssgOfficer()->create(['username' => 'ssg.lead']);
    User::factory()->volunteer()->create(['username' => 'taken']);
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);

    try {
        app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, $data->name, $data->username, $data->departmentId));
        $errors = [];
    } catch (ValidationException $validationException) {
        $errors = array_keys($validationException->errors());
    }

    expect($errors)->toBe([$field]);
})->with([
    'unknown department' => [new UpdateVolunteerData(0, 'Vic', 'vic', 999), 'department_id'],
    'taken username' => [new UpdateVolunteerData(0, 'Vic', 'Taken', null), 'username'],
    'staff username' => [new UpdateVolunteerData(0, 'Vic', 'ssg.lead', null), 'username'],
    'empty name' => [new UpdateVolunteerData(0, '', 'vic', null), 'name'],
]);

it('accepts the volunteer own username', function (): void {
    $officer = Support::userWithRole(Role::SsgOfficer);
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);

    app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, 'Vic Reyes', 'VIC', null));

    expect($volunteer->refresh()->name)->toBe('Vic Reyes');
});
