<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTableColumns;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Filament\Admin\Pages\ChangePassword as AdminChangePassword;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Organizer\Pages\ChangePassword as OrganizerChangePassword;
use App\Filament\Organizer\Resources\Volunteers\Pages\CreateVolunteer;
use App\Filament\Organizer\Resources\Volunteers\Pages\EditVolunteer;
use App\Filament\Organizer\Resources\Volunteers\Pages\ListVolunteers;
use App\Filament\Organizer\Resources\Volunteers\VolunteerResource;
use App\Filament\Publication\Pages\ChangePassword as PublicationChangePassword;
use App\Filament\Tabulator\Pages\ChangePassword as TabulatorChangePassword;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('places every account page in the accounts navigation group with its own sort', function (): void {
    expect(UserResource::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(VolunteerResource::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(AdminChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(UserResource::getNavigationSort())->toBe(10)
        ->and(VolunteerResource::getNavigationSort())->toBe(20)
        ->and(AdminChangePassword::getNavigationSort())->toBe(100);
});

it('shows the staff user form as an identity section and an access section', function (string $page, array $arguments): void {
    Filament::setCurrentPanel('admin');
    actingAs(Support::userWithRole(Role::Admin));

    Livewire::test($page, $arguments)
        ->assertOk()
        ->assertSee('Identity')
        ->assertSee('Access')
        ->assertSee('Full name')
        ->assertSee('Email address')
        ->assertSee('Role');
})->with([
    'create' => [CreateUser::class, []],
]);

it('explains on the edit form that the username is fixed', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(Support::userWithRole(Role::Admin));
    $staff = User::factory()->tabulator()->create();

    Livewire::test(EditUser::class, ['record' => $staff->id])
        ->assertSee('The username cannot be changed after the account is created.');
});

it('shows a role badge with its label and an empty-safe active column in the staff table', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(Support::userWithRole(Role::Admin));
    $staff = User::factory()->tabulator()->create(['name' => 'Cora Audit', 'username' => 'cora.audit']);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$staff])
        ->assertTableColumnFormattedStateSet('role', 'COA member', $staff)
        ->assertSee('Cora Audit')
        ->assertSee('@cora.audit');
});

it('keeps the username and created columns toggleable and hidden by default', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(Support::userWithRole(Role::Admin));

    $columns = AccountsTableColumns::of(Livewire::test(ListUsers::class)->instance());

    expect($columns['username']->isToggledHiddenByDefault())->toBeTrue()
        ->and($columns['created_at']->isToggledHiddenByDefault())->toBeTrue()
        ->and($columns['email']->isToggleable())->toBeTrue()
        ->and($columns['email']->isToggledHiddenByDefault())->toBeFalse();
});

it('colours and marks each staff role in one place', function (): void {
    expect(UserResource::roleColor(Role::Admin))->toBe('primary')
        ->and(UserResource::roleColor(Role::Tabulator))->toBe('warning')
        ->and(UserResource::roleIcon(Role::Publication)->name)->toBe('OutlinedTv');
});

it('shows the volunteer form as an identity section and an assignment section', function (): void {
    Filament::setCurrentPanel('organizer');
    Support::bindDepartments();
    actingAs(Support::userWithRole(Role::Organizer));
    $volunteer = User::factory()->volunteer()->create();

    Livewire::test(CreateVolunteer::class)
        ->assertOk()
        ->assertSee('Identity')
        ->assertSee('Assignment')
        ->assertSee('Department');

    Livewire::test(EditVolunteer::class, ['record' => $volunteer->id])
        ->assertOk()
        ->assertSee('Assignment');
});

it('shows the empty state of the volunteer list with a create action for the officer', function (): void {
    Filament::setCurrentPanel('organizer');
    Support::bindDepartments();
    actingAs(Support::userWithRole(Role::Organizer));

    Livewire::test(ListVolunteers::class)
        ->assertSee('No volunteer accounts yet')
        ->assertSee('New volunteer');
});

it('hides the create action of the volunteer empty state from a read-only role', function (): void {
    Filament::setCurrentPanel('organizer');
    Support::bindDepartments();
    actingAs(Support::userWithRole(Role::Tabulator));

    Livewire::test(ListVolunteers::class)
        ->assertSee('No volunteer accounts yet')
        ->assertDontSee('New volunteer');
});

it('shows a department placeholder for a volunteer without one', function (): void {
    Filament::setCurrentPanel('organizer');
    Support::bindDepartments();
    actingAs(Support::userWithRole(Role::Organizer));
    $volunteer = User::factory()->volunteer()->create();

    Livewire::test(ListVolunteers::class)
        ->assertCanSeeTableRecords([$volunteer])
        ->assertSee('No department');
});

it('shows the change password form as two sections on every panel', function (string $panel, Role $role, string $page): void {
    Filament::setCurrentPanel($panel);
    actingAs(Support::userWithRole($role));

    Livewire::test($page)
        ->assertOk()
        ->assertSee('Your password')
        ->assertSee('New password')
        ->assertSee('Confirm the new password')
        ->assertSee('mixes upper and lower case letters');
})->with([
    'admin' => ['admin', Role::Admin, AdminChangePassword::class],
    'organizer' => ['organizer', Role::Organizer, OrganizerChangePassword::class],
    'tabulator' => ['tabulator', Role::Tabulator, TabulatorChangePassword::class],
    'publication' => ['publication', Role::Publication, PublicationChangePassword::class],
]);

it('keeps the change password pages in the accounts group on every panel', function (): void {
    expect(AdminChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(OrganizerChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(TabulatorChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(PublicationChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts);
});
