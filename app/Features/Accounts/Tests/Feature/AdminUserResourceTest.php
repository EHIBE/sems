<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Shared\Authorization\Role;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    Support::recordNotifications();
});

it('shows the staff users resource to the admin only', function (Role $role, bool $expected): void {
    actingAs(Support::userWithRole($role));

    expect(UserResource::canAccess())->toBe($expected)
        ->and(UserResource::canCreate())->toBe($expected);
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, false],
    'tabulator' => [Role::Tabulator, false],
    'publication staff' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the pages of the resource to every other role', function (Role $role): void {
    actingAs(Support::userWithRole($role));
    $staff = User::factory()->tabulator()->create();

    Livewire::test(ListUsers::class)->assertForbidden();
    Livewire::test(CreateUser::class)->assertForbidden();
    Livewire::test(EditUser::class, ['record' => $staff->id])->assertForbidden();
})->with([
    'organizer' => [Role::Organizer],
    'tabulator' => [Role::Tabulator],
    'publication staff' => [Role::Publication],
    'volunteer' => [Role::Volunteer],
]);

it('lists staff users and leaves volunteers out', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $staff = User::factory()->tabulator()->count(2)->create();
    $volunteers = User::factory()->volunteer()->count(2)->create();

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords($staff)
        ->assertCanNotSeeTableRecords($volunteers);
});

it('creates a staff account through the action and shows the password once', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    actingAs($admin);

    $create = Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Cora Audit', 'username' => 'cora', 'email' => 'cora@example.test', 'role' => 'tabulator'])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::query()->where('username', 'cora')->firstOrFail();
    $notification = Support::lastNotification();
    $password = Support::vaultedPassword($user);

    $create->assertRedirect(UserResource::getUrl('index', ['tableAction' => 'showCredential', 'tableActionRecord' => $user->id]));
    Livewire::test(ListUsers::class)
        ->mountAction(TestAction::make('showCredential')->table($user))
        ->assertMountedActionModalSee([$password, 'Username: cora']);

    expect($user->role)->toBe(Role::Tabulator)
        ->and($user->must_change_password)->toBeTrue()
        ->and($notification['title'] ?? null)->toBe('Staff account created for cora.')
        ->and(json_encode($notification))->not->toContain($password)
        ->and(Support::passwordMatches($user, $password))->toBeTrue()
        ->and(Support::audit('account.created'))->toHaveCount(1)
        ->and(Support::audit('account.created')[0]['actor_id'])->toBe($admin->id);
});

it('validates the create form and shows action errors on the right fields', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    User::factory()->tabulator()->create(['username' => 'taken', 'email' => 'taken@example.test']);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => '', 'username' => '', 'email' => '', 'role' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'username' => 'required', 'email' => 'required', 'role' => 'required']);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Cora', 'username' => 'Taken', 'email' => 'cora@example.test', 'role' => 'tabulator'])
        ->call('create')
        ->assertHasFormErrors(['username']);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Cora', 'username' => 'cora', 'email' => 'TAKEN@example.test', 'role' => 'tabulator'])
        ->call('create')
        ->assertHasFormErrors(['email']);

    assertDatabaseCount('users', 2);
});

it('offers the four staff roles and not the volunteer role', function (): void {
    actingAs(Support::userWithRole(Role::Admin));

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Vic', 'username' => 'vic', 'email' => 'vic@example.test', 'role' => 'volunteer'])
        ->call('create')
        ->assertHasFormErrors(['role']);

    assertDatabaseCount('users', 1);
});

it('edits the name, email and role of a staff account but never the username', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $staff = User::factory()->tabulator()->create(['name' => 'Old', 'username' => 'coa.old', 'email' => 'old@example.test']);

    Livewire::test(EditUser::class, ['record' => $staff->id])
        ->assertSchemaStateSet(['name' => 'Old', 'username' => 'coa.old', 'email' => 'old@example.test', 'role' => 'tabulator'])
        ->fillForm(['name' => 'New', 'email' => 'new@example.test', 'role' => 'publication', 'username' => 'hacked'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('users', ['id' => $staff->id, 'name' => 'New', 'username' => 'coa.old', 'email' => 'new@example.test', 'role' => 'publication']);
});

it('never puts the password hash or tokens into the edit form state', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $staff = User::factory()->tabulator()->create();

    $component = Livewire::test(EditUser::class, ['record' => $staff->id]);

    /** @var array<string, mixed> $state */
    $state = $component->get('data');

    expect(array_keys($state))->toBe(['name', 'username', 'email', 'role']);
});

it('refuses to change the own role of the administrator', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $admin->id])
        ->fillForm(['role' => 'tabulator'])
        ->call('save')
        ->assertHasFormErrors(['role']);

    expect($admin->refresh()->role)->toBe(Role::Admin);
});

it('does not open a volunteer in the staff resource', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $volunteer = User::factory()->volunteer()->create();

    Livewire::test(EditUser::class, ['record' => $volunteer->id])->assertNotFound();
});

it('deactivates and reactivates a staff account from the table', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $staff = User::factory()->tabulator()->create();
    Support::token($staff);
    Support::startSession($staff);

    Livewire::test(ListUsers::class)
        ->assertTableActionVisible('deactivate', $staff)
        ->assertTableActionHidden('reactivate', $staff)
        ->callTableAction('deactivate', $staff, ['reason' => 'Left COA'])
        ->assertHasNoTableActionErrors()
        ->assertTableActionHidden('deactivate', $staff)
        ->assertTableActionVisible('reactivate', $staff);

    expect($staff->refresh()->active)->toBeFalse()
        ->and($staff->tokens()->count())->toBe(0)
        ->and(Support::sessionCount($staff))->toBe(0)
        ->and(Support::audit('account.deactivated')[0]['reason'])->toBe('Left COA');

    Livewire::test(ListUsers::class)->callTableAction('reactivate', $staff);

    expect($staff->refresh()->active)->toBeTrue();
});

it('does not let the administrator deactivate their own account from the table', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    actingAs($admin);

    Livewire::test(ListUsers::class)->callTableAction('deactivate', $admin);

    $notification = Support::lastNotification();

    expect($admin->refresh()->active)->toBeTrue()
        ->and($notification['title'] ?? null)->toBe('The account was not deactivated')
        ->and($notification['body'] ?? null)->toBe('You cannot deactivate your own account.');
});

it('resets a staff password from the table and shows the new password once', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $staff = User::factory()->publication()->create();
    Support::startSession($staff);

    $component = Livewire::test(ListUsers::class)
        ->callTableAction('resetPassword', $staff)
        ->assertHasNoTableActionErrors();

    $notification = Support::lastNotification();
    $password = Support::vaultedPassword($staff);

    $component->assertMountedActionModalSee([$password, 'Username: '.$staff->username]);

    expect($notification['title'] ?? null)->toBe('Password reset for '.$staff->username.'.')
        ->and(json_encode($notification))->not->toContain($password)
        ->and(json_encode($component->get('mountedActions')))->not->toContain($password)
        ->and(Support::passwordMatches($staff, $password))->toBeTrue()
        ->and(Support::passwordMatches($staff, 'password'))->toBeFalse()
        ->and($staff->refresh()->must_change_password)->toBeTrue()
        ->and(Support::sessionCount($staff))->toBe(0)
        ->and(Support::audit('account.password_reset'))->toHaveCount(1);
});

it('has no bulk actions and no delete action', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $staff = User::factory()->tabulator()->create();

    Livewire::test(ListUsers::class)
        ->assertTableActionDoesNotExist('delete', record: $staff)
        ->assertTableBulkActionDoesNotExist('delete');
});
