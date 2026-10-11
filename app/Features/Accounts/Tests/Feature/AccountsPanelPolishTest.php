<?php

declare(strict_types=1);

use App\Features\Accounts\Filament\Coa\Pages\ChangePassword as CoaChangePassword;
use App\Features\Accounts\Filament\Jpg\Pages\ChangePassword as JpgChangePassword;
use App\Features\Accounts\Filament\Jpg\Resources\UserResource;
use App\Features\Accounts\Filament\Jpg\Resources\UserResource\Pages\CreateUser;
use App\Features\Accounts\Filament\Jpg\Resources\UserResource\Pages\EditUser;
use App\Features\Accounts\Filament\Jpg\Resources\UserResource\Pages\ListUsers;
use App\Features\Accounts\Filament\Ssg\Pages\ChangePassword as SsgChangePassword;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages\CreateVolunteer;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages\EditVolunteer;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages\ListVolunteers;
use App\Features\Accounts\Filament\Tvp\Pages\ChangePassword as TvpChangePassword;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTableColumns;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\Role;
use App\Shared\Filament\PanelNavigationGroup;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('places every account page in the accounts navigation group with its own sort', function (): void {
    expect(UserResource::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(VolunteerResource::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(JpgChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(UserResource::getNavigationSort())->toBe(10)
        ->and(VolunteerResource::getNavigationSort())->toBe(20)
        ->and(JpgChangePassword::getNavigationSort())->toBe(100);
});

it('shows the staff user form as an identity section and an access section', function (string $page, array $arguments): void {
    Filament::setCurrentPanel('jpg');
    actingAs(Support::userWithRole(Role::JpgAdmin));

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
    Filament::setCurrentPanel('jpg');
    actingAs(Support::userWithRole(Role::JpgAdmin));
    $staff = User::factory()->coaMember()->create();

    Livewire::test(EditUser::class, ['record' => $staff->id])
        ->assertSee('The username cannot be changed after the account is created.');
});

it('shows a role badge with its label and an empty-safe active column in the staff table', function (): void {
    Filament::setCurrentPanel('jpg');
    actingAs(Support::userWithRole(Role::JpgAdmin));
    $staff = User::factory()->coaMember()->create(['name' => 'Cora Audit', 'username' => 'cora.audit']);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$staff])
        ->assertTableColumnFormattedStateSet('role', 'COA member', $staff)
        ->assertSee('Cora Audit')
        ->assertSee('@cora.audit');
});

it('keeps the username and created columns toggleable and hidden by default', function (): void {
    Filament::setCurrentPanel('jpg');
    actingAs(Support::userWithRole(Role::JpgAdmin));

    $columns = AccountsTableColumns::of(Livewire::test(ListUsers::class)->instance());

    expect($columns['username']->isToggledHiddenByDefault())->toBeTrue()
        ->and($columns['created_at']->isToggledHiddenByDefault())->toBeTrue()
        ->and($columns['email']->isToggleable())->toBeTrue()
        ->and($columns['email']->isToggledHiddenByDefault())->toBeFalse();
});

it('colours and marks each staff role in one place', function (): void {
    expect(UserResource::roleColor(Role::JpgAdmin))->toBe('primary')
        ->and(UserResource::roleColor(Role::CoaMember))->toBe('warning')
        ->and(UserResource::roleIcon(Role::TvpStaff)->name)->toBe('OutlinedTv');
});

it('shows the volunteer form as an identity section and an assignment section', function (): void {
    Filament::setCurrentPanel('ssg');
    Support::bindDepartments();
    actingAs(Support::userWithRole(Role::SsgOfficer));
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
    Filament::setCurrentPanel('ssg');
    Support::bindDepartments();
    actingAs(Support::userWithRole(Role::SsgOfficer));

    Livewire::test(ListVolunteers::class)
        ->assertSee('No volunteer accounts yet')
        ->assertSee('New volunteer');
});

it('hides the create action of the volunteer empty state from a read-only role', function (): void {
    Filament::setCurrentPanel('ssg');
    Support::bindDepartments();
    actingAs(Support::userWithRole(Role::CoaMember));

    Livewire::test(ListVolunteers::class)
        ->assertSee('No volunteer accounts yet')
        ->assertDontSee('New volunteer');
});

it('shows a department placeholder for a volunteer without one', function (): void {
    Filament::setCurrentPanel('ssg');
    Support::bindDepartments();
    actingAs(Support::userWithRole(Role::SsgOfficer));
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
    'jpg' => ['jpg', Role::JpgAdmin, JpgChangePassword::class],
    'ssg' => ['ssg', Role::SsgOfficer, SsgChangePassword::class],
    'coa' => ['coa', Role::CoaMember, CoaChangePassword::class],
    'tvp' => ['tvp', Role::TvpStaff, TvpChangePassword::class],
]);

it('keeps the change password pages in the accounts group on every panel', function (): void {
    expect(JpgChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(SsgChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(CoaChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts)
        ->and(TvpChangePassword::getNavigationGroup())->toBe(PanelNavigationGroup::Accounts);
});
