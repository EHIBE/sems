<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Filament\Tabulator\Resources\Volunteers\Pages\CreateVolunteer;
use App\Filament\Tabulator\Resources\Volunteers\Pages\EditVolunteer;
use App\Filament\Tabulator\Resources\Volunteers\Pages\ListVolunteers;
use App\Filament\Tabulator\Resources\Volunteers\VolunteerResource;
use App\Shared\Authorization\Role;
use Filament\Actions\Exceptions\ActionNotResolvableException;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
    Support::recordNotifications();
});

it('shows the volunteer resource to the roles that may read volunteer accounts', function (Role $role, bool $canAccess, bool $canCreate): void {
    actingAs(Support::userWithRole($role));
    $volunteer = User::factory()->volunteer()->create();

    expect(VolunteerResource::canAccess())->toBe($canAccess)
        ->and(VolunteerResource::canCreate())->toBe($canCreate)
        ->and(VolunteerResource::canEdit($volunteer))->toBe($canCreate)
        ->and(VolunteerResource::canDelete($volunteer))->toBeFalse();
})->with([
    'tabulator' => [Role::Tabulator, true, true],
    'admin' => [Role::Admin, true, true],
    'organizer' => [Role::Organizer, false, false],
    'publication staff' => [Role::Publication, false, false],
    'volunteer' => [Role::Volunteer, false, false],
]);

it('refuses the pages of the resource to the roles without access', function (Role $role): void {
    actingAs(Support::userWithRole($role));
    $volunteer = User::factory()->volunteer()->create();

    Livewire::test(ListVolunteers::class)->assertForbidden();
    Livewire::test(CreateVolunteer::class)->assertForbidden();
    Livewire::test(EditVolunteer::class, ['record' => $volunteer->id])->assertForbidden();
})->with([
    'organizer' => [Role::Organizer],
    'publication staff' => [Role::Publication],
    'volunteer' => [Role::Volunteer],
]);

it('serves the volunteer accounts screen in the tabulator panel only', function (): void {
    actingAs(Support::userWithRole(Role::Tabulator));

    get('/tabulator/volunteers')->assertOk();

    actingAs(Support::userWithRole(Role::Organizer));

    get('/organizer/volunteers')->assertNotFound();
    get('/tabulator/volunteers')->assertForbidden();
});

it('lists volunteers without a team column and leaves staff out', function (): void {
    actingAs(Support::userWithRole(Role::Tabulator));
    $volunteer = User::factory()->volunteer()->create();
    $staff = User::factory()->tabulator()->create();

    Livewire::test(ListVolunteers::class)
        ->assertCanSeeTableRecords([$volunteer])
        ->assertCanNotSeeTableRecords([$staff])
        ->assertTableColumnDoesNotExist('team_id');
});

it('creates a volunteer through the action and shows the password once', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    actingAs($officer);

    $create = Livewire::test(CreateVolunteer::class)
        ->fillForm(['name' => 'Vic Reyes', 'username' => 'vic.reyes'])
        ->call('create')
        ->assertHasNoFormErrors();

    $volunteer = User::query()->where('username', 'vic.reyes')->firstOrFail();
    $notification = Support::lastNotification();
    $password = Support::vaultedPassword($volunteer);

    $create->assertRedirect(VolunteerResource::getUrl('index', ['tableAction' => 'showCredential', 'tableActionRecord' => $volunteer->id]));
    Livewire::test(ListVolunteers::class)
        ->mountAction(TestAction::make('showCredential')->table($volunteer))
        ->assertMountedActionModalSee([$password, 'Username: vic.reyes']);

    expect($volunteer->role)->toBe(Role::Volunteer)
        ->and($volunteer->email)->toBeNull()
        ->and($volunteer->must_change_password)->toBeTrue()
        ->and($notification['title'] ?? null)->toBe('Volunteer account created for vic.reyes.')
        ->and(json_encode($notification))->not->toContain($password)
        ->and(Support::passwordMatches($volunteer, $password))->toBeTrue()
        ->and(Support::audit('account.created')[0]['actor_id'])->toBe($officer->id);
});

it('validates the create form and maps action errors to the fields', function (): void {
    actingAs(Support::userWithRole(Role::Tabulator));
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

it('asks for no team and ignores one sent with the form', function (): void {
    actingAs(Support::userWithRole(Role::Tabulator));

    Livewire::test(CreateVolunteer::class)
        ->assertFormFieldDoesNotExist('team_id')
        ->set('data.team_id', 999)
        ->fillForm(['name' => 'Vic', 'username' => 'vic'])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('users', ['username' => 'vic', 'role' => 'volunteer']);
});

it('edits the name and username of a volunteer', function (): void {
    actingAs(Support::userWithRole(Role::Tabulator));
    $volunteer = User::factory()->volunteer()->create(['name' => 'Old', 'username' => 'old.one']);

    Livewire::test(EditVolunteer::class, ['record' => $volunteer->id])
        ->assertSchemaStateSet(['name' => 'Old', 'username' => 'old.one'])
        ->fillForm(['name' => 'New', 'username' => 'New.One'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('users', ['id' => $volunteer->id, 'name' => 'New', 'username' => 'new.one']);
});

it('never puts the password hash or tokens into the edit form state', function (): void {
    actingAs(Support::userWithRole(Role::Tabulator));
    $volunteer = User::factory()->volunteer()->create();

    $component = Livewire::test(EditVolunteer::class, ['record' => $volunteer->id]);

    /** @var array<string, mixed> $state */
    $state = $component->get('data');

    expect(array_keys($state))->toBe(['name', 'username']);
});

it('does not open a staff account in the volunteer resource', function (): void {
    actingAs(Support::userWithRole(Role::Tabulator));
    $staff = User::factory()->tabulator()->create();

    Livewire::test(EditVolunteer::class, ['record' => $staff->id])->assertNotFound();
});

it('deactivates and reactivates a volunteer from the table', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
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
    actingAs(Support::userWithRole(Role::Tabulator));
    $volunteer = User::factory()->volunteer()->create();
    Support::token($volunteer);

    $component = Livewire::test(ListVolunteers::class)->callTableAction('resetPassword', $volunteer);

    $notification = Support::lastNotification();
    $password = Support::vaultedPassword($volunteer);

    $component->assertMountedActionModalSee([$password, 'Username: '.$volunteer->username]);

    expect($notification['title'] ?? null)->toBe('Password reset for '.$volunteer->username.'.')
        ->and(json_encode($notification))->not->toContain($password)
        ->and(json_encode($component->get('mountedActions')))->not->toContain($password)
        ->and(Support::passwordMatches($volunteer, $password))->toBeTrue()
        ->and($volunteer->refresh()->tokens()->count())->toBe(0)
        ->and($volunteer->must_change_password)->toBeTrue();
});

it('cannot reach a staff account through a forged table action', function (): void {
    actingAs(Support::userWithRole(Role::Tabulator));
    $staff = User::factory()->tabulator()->create();

    expect(fn () => Livewire::test(ListVolunteers::class)->callTableAction('deactivate', $staff))
        ->toThrow(ActionNotResolvableException::class, "Record [{$staff->id}] no longer exists.");

    expect($staff->refresh()->active)->toBeTrue()
        ->and(Support::audit('account.deactivated'))->toBe([]);
});
