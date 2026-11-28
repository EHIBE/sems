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

it('lets the tabulator and the admin edit a volunteer', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $volunteer = User::factory()->volunteer()->create(['name' => 'Old Name', 'username' => 'old.name']);

    app(UpdateVolunteerAction::class)->execute($actor->toActorData(), new UpdateVolunteerData($volunteer->id, ' New Name ', 'New.Name'));

    assertDatabaseHas('users', ['id' => $volunteer->id, 'name' => 'New Name', 'username' => 'new.name']);
})->with([
    'tabulator' => [Role::Tabulator],
    'admin' => [Role::Admin],
]);

it('records the changed fields before and after', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->create(['name' => 'Vic', 'username' => 'vic']);

    app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, 'Victor', 'vic'));

    $rows = Support::audit('account.updated');
    $before = $rows[0]['before'] ?? [];
    $after = $rows[0]['after'] ?? [];
    ksort($before);
    ksort($after);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($officer->id)
        ->and($before)->toBe(['name' => 'Vic', 'username' => 'vic'])
        ->and($after)->toBe(['name' => 'Victor', 'username' => 'vic']);
});

it('keeps the sign-in of a volunteer whose details change', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);
    $token = Support::token($volunteer);

    app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, 'Vic Reyes', 'vic.reyes'));

    Support::get('/api/v1/me', $token)->assertOk()->assertJsonPath('username', 'vic.reyes');
});

it('writes nothing when nothing changes', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->create();

    app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, $volunteer->name, $volunteer->username));

    expect(Support::audit('account.updated'))->toBe([]);
});

it('refuses the roles that may not manage volunteers and audits the denial', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $volunteer = User::factory()->volunteer()->create(['name' => 'Vic']);

    expect(fn () => app(UpdateVolunteerAction::class)->execute($actor->toActorData(), new UpdateVolunteerData($volunteer->id, 'Hacked', $volunteer->username)))
        ->toThrow(AuthorizationException::class);

    expect($volunteer->refresh()->name)->toBe('Vic')
        ->and(Support::audit('auth.denied'))->toHaveCount(1);
})->with([
    'organizer' => [Role::Organizer],
    'publication staff' => [Role::Publication],
    'volunteer' => [Role::Volunteer],
]);

it('does not find a staff account through the volunteer action', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $staff = User::factory()->organizer()->create();

    expect(fn () => app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($staff->id, 'Name', 'coa.x')))
        ->toThrow(ModelNotFoundException::class);
});

it('rejects a taken username and a bad name', function (UpdateVolunteerData $data, string $field): void {
    $officer = User::factory()->tabulator()->create(['username' => 'coa.lead']);
    User::factory()->volunteer()->create(['username' => 'taken']);
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);

    try {
        app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, $data->name, $data->username));
        $errors = [];
    } catch (ValidationException $validationException) {
        $errors = array_keys($validationException->errors());
    }

    expect($errors)->toBe([$field]);
})->with([
    'taken username' => [new UpdateVolunteerData(0, 'Vic', 'Taken'), 'username'],
    'staff username' => [new UpdateVolunteerData(0, 'Vic', 'coa.lead'), 'username'],
    'empty name' => [new UpdateVolunteerData(0, '', 'vic'), 'name'],
]);

it('accepts the volunteer own username', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);

    app(UpdateVolunteerAction::class)->execute($officer->toActorData(), new UpdateVolunteerData($volunteer->id, 'Vic Reyes', 'VIC'));

    expect($volunteer->refresh()->name)->toBe('Vic Reyes');
});
