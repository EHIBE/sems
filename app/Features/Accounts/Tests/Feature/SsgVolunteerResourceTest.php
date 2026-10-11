<?php

declare(strict_types=1);

use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages\CreateVolunteer;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages\EditVolunteer;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages\ListVolunteers;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\Role;
use Filament\Actions\Exceptions\ActionNotResolvableException;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
    Support::recordNotifications();
    Support::bindDepartments();
});

it('shows the volunteer resource to the roles that may read volunteer accounts', function (Role $role, bool $canAccess, bool $canCreate): void {
    actingAs(Support::userWithRole($role));
    $volunteer = User::factory()->volunteer()->create();

    expect(VolunteerResource::canAccess())->toBe($canAccess)
        ->and(VolunteerResource::canCreate())->toBe($canCreate)
        ->and(VolunteerResource::canEdit($volunteer))->toBe($canCreate)
        ->and(VolunteerResource::canDelete($volunteer))->toBeFalse();
})->with([
    'ssg officer' => [Role::SsgOfficer, true, true],
    'jpg administrator' => [Role::JpgAdmin, true, true],
    'coa member reads only' => [Role::CoaMember, true, false],
    'tvp staff' => [Role::TvpStaff, false, false],
    'volunteer' => [Role::Volunteer, false, false],
]);

it('refuses the pages of the resource to the roles without access', function (Role $role): void {
    actingAs(Support::userWithRole($role));
    $volunteer = User::factory()->volunteer()->create();

    Livewire::test(ListVolunteers::class)->assertForbidden();
    Livewire::test(CreateVolunteer::class)->assertForbidden();
    Livewire::test(EditVolunteer::class, ['record' => $volunteer->id])->assertForbidden();
})->with([
    'tvp staff' => [Role::TvpStaff],
    'volunteer' => [Role::Volunteer],
]);

it('lets the coa member read the list but not create or edit', function (): void {
    actingAs(Support::userWithRole(Role::CoaMember));
    $volunteer = User::factory()->volunteer()->create();

    Livewire::test(ListVolunteers::class)->assertCanSeeTableRecords([$volunteer]);
    Livewire::test(CreateVolunteer::class)->assertForbidden();
    Livewire::test(EditVolunteer::class, ['record' => $volunteer->id])->assertForbidden();
});

it('lists volunteers with their department and leaves staff out', function (): void {
    $departmentId = Support::department('CEAT');
    actingAs(Support::userWithRole(Role::SsgOfficer));
    $volunteer = User::factory()->volunteer()->inDepartment($departmentId)->create();
    $staff = User::factory()->coaMember()->create();

    Livewire::test(ListVolunteers::class)
        ->assertCanSeeTableRecords([$volunteer])
        ->assertCanNotSeeTableRecords([$staff])
        ->assertTableColumnFormattedStateSet('department_id', 'CEAT - CEAT College', $volunteer);
});

it('creates a volunteer through the action and shows the password once', function (): void {
    $departmentId = Support::department('BC');
    $officer = Support::userWithRole(Role::SsgOfficer);
    actingAs($officer);

    Livewire::test(CreateVolunteer::class)
        ->fillForm(['name' => 'Vic Reyes', 'username' => 'vic.reyes', 'department_id' => $departmentId])
        ->call('create')
        ->assertHasNoFormErrors();

    $volunteer = User::query()->where('username', 'vic.reyes')->firstOrFail();
    $notification = Support::lastNotification();

    expect($volunteer->role)->toBe(Role::Volunteer)
        ->and($volunteer->department_id)->toBe($departmentId)
        ->and($volunteer->email)->toBeNull()
        ->and($volunteer->must_change_password)->toBeTrue()
        ->and($notification['title'] ?? null)->toBe('Volunteer account created')
        ->and($notification['duration'] ?? null)->toBe('persistent')
        ->and(Support::passwordMatches($volunteer, Support::notifiedPassword()))->toBeTrue()
        ->and(Support::audit('account.created')[0]['actor_id'])->toBe($officer->id);
});

it('creates a volunteer without a department', function (): void {
    actingAs(Support::userWithRole(Role::SsgOfficer));

    Livewire::test(CreateVolunteer::class)
        ->fillForm(['name' => 'Vic Reyes', 'username' => 'vic'])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('users', ['username' => 'vic', 'department_id' => null, 'role' => 'volunteer']);
});

it('validates the create form and maps action errors to the fields', function (): void {
    actingAs(Support::userWithRole(Role::SsgOfficer));
    User::factory()->volunteer()->create(['username' => 'taken']);

    Livewire::test(CreateVolunteer::class)
        ->fillForm(['name' => '', 'username' => ''])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'username' => 'required']);

    Livewire::test(CreateVolunteer::class)
        ->fillForm(['name' => 'Vic', 'username' => 'TAKEN'])
        ->call('create')
        ->assertHasFormErrors(['username']);

    assertDatabaseCount('users', 2);
});

it('offers the departments of the directory and refuses an unknown one', function (): void {
    $departmentId = Support::department('SHS');
    actingAs(Support::userWithRole(Role::SsgOfficer));

    Livewire::test(CreateVolunteer::class)
        ->assertFormFieldExists('department_id', fn (Select $select): bool => $select->getOptions() === [$departmentId => 'SHS - SHS College']);

    Livewire::test(CreateVolunteer::class)
        ->fillForm(['name' => 'Vic', 'username' => 'vic', 'department_id' => 999])
        ->call('create')
        ->assertHasFormErrors(['department_id']);
});

it('edits the name, username and department of a volunteer', function (): void {
    $departmentId = Support::department('CHS');
    actingAs(Support::userWithRole(Role::SsgOfficer));
    $volunteer = User::factory()->volunteer()->create(['name' => 'Old', 'username' => 'old.one']);

    Livewire::test(EditVolunteer::class, ['record' => $volunteer->id])
        ->assertSchemaStateSet(['name' => 'Old', 'username' => 'old.one', 'department_id' => null])
        ->fillForm(['name' => 'New', 'username' => 'New.One', 'department_id' => $departmentId])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('users', ['id' => $volunteer->id, 'name' => 'New', 'username' => 'new.one', 'department_id' => $departmentId]);
});

it('never puts the password hash or tokens into the edit form state', function (): void {
    actingAs(Support::userWithRole(Role::SsgOfficer));
    $volunteer = User::factory()->volunteer()->create();

    $component = Livewire::test(EditVolunteer::class, ['record' => $volunteer->id]);

    /** @var array<string, mixed> $state */
    $state = $component->get('data');

    expect(array_keys($state))->toBe(['name', 'username', 'department_id']);
});

it('does not open a staff account in the volunteer resource', function (): void {
    actingAs(Support::userWithRole(Role::SsgOfficer));
    $staff = User::factory()->coaMember()->create();

    Livewire::test(EditVolunteer::class, ['record' => $staff->id])->assertNotFound();
});

it('deactivates and reactivates a volunteer from the table', function (): void {
    $officer = Support::userWithRole(Role::SsgOfficer);
    actingAs($officer);
    $volunteer = User::factory()->volunteer()->create();
    $token = Support::token($volunteer);

    Livewire::test(ListVolunteers::class)
        ->assertTableActionVisible('deactivate', $volunteer)
        ->callTableAction('deactivate', $volunteer, ['reason' => 'Left the committee'])
        ->assertTableActionHidden('deactivate', $volunteer)
        ->assertTableActionVisible('reactivate', $volunteer);

    expect($volunteer->refresh()->active)->toBeFalse();
    Support::get('/api/v1/me', $token)->assertUnauthorized();

    actingAs($officer);
    Livewire::test(ListVolunteers::class)->callTableAction('reactivate', $volunteer);

    expect($volunteer->refresh()->active)->toBeTrue();
});

it('resets a volunteer password from the table and shows the new password once', function (): void {
    actingAs(Support::userWithRole(Role::SsgOfficer));
    $volunteer = User::factory()->volunteer()->create();
    Support::token($volunteer);

    Livewire::test(ListVolunteers::class)->callTableAction('resetPassword', $volunteer);

    $notification = Support::lastNotification();

    expect($notification['title'] ?? null)->toBe('Password reset')
        ->and($notification['duration'] ?? null)->toBe('persistent')
        ->and(Support::passwordMatches($volunteer, Support::notifiedPassword()))->toBeTrue()
        ->and($volunteer->refresh()->tokens()->count())->toBe(0)
        ->and($volunteer->must_change_password)->toBeTrue();
});

it('hides every write action from the coa member', function (): void {
    actingAs(Support::userWithRole(Role::CoaMember));
    $volunteer = User::factory()->volunteer()->create();

    Livewire::test(ListVolunteers::class)
        ->assertTableActionHidden('deactivate', $volunteer)
        ->assertTableActionHidden('resetPassword', $volunteer)
        ->assertTableActionHidden('edit', $volunteer);
});

it('stops a forged table action of the coa member and keeps the account active', function (string $action): void {
    actingAs(Support::userWithRole(Role::CoaMember));
    $volunteer = User::factory()->volunteer()->create();
    Support::token($volunteer);

    Livewire::test(ListVolunteers::class)
        ->call('mountAction', $action, [], ['table' => true, 'recordKey' => (string) $volunteer->id])
        ->call('callMountedAction');

    expect($volunteer->refresh()->active)->toBeTrue()
        ->and($volunteer->tokens()->count())->toBe(1)
        ->and(Support::passwordMatches($volunteer, 'password'))->toBeTrue()
        ->and(Support::audit('account.deactivated'))->toBe([])
        ->and(Support::audit('account.password_reset'))->toBe([]);
})->with(['deactivate', 'resetPassword']);

it('cannot reach a staff account through a forged table action', function (): void {
    actingAs(Support::userWithRole(Role::SsgOfficer));
    $staff = User::factory()->coaMember()->create();

    expect(fn () => Livewire::test(ListVolunteers::class)->callTableAction('deactivate', $staff))
        ->toThrow(ActionNotResolvableException::class, "Record [{$staff->id}] no longer exists.");

    expect($staff->refresh()->active)->toBeTrue()
        ->and(Support::audit('account.deactivated'))->toBe([]);
});
