<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Filament\Admin\Pages\VolunteerPasswordsPage;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    Support::recordNotifications();
});

it('lets JPG reset a volunteer password, shows it once and audits it', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $volunteer = User::factory()->volunteer()->create();

    $component = Livewire::test(VolunteerPasswordsPage::class)->callTableAction('resetPassword', $volunteer);

    $password = Support::vaultedPassword($volunteer);

    $component->assertMountedActionModalSee([$password, 'Username: '.$volunteer->username]);

    expect(Support::passwordMatches($volunteer, $password))->toBeTrue()
        ->and($volunteer->refresh()->must_change_password)->toBeTrue()
        ->and(Support::audit('account.password_reset'))->toHaveCount(1)
        ->and(Support::everythingAudited())->not->toContain($password);
});

it('lists volunteers only and never a staff account', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $volunteer = User::factory()->volunteer()->create();
    $staff = User::factory()->tabulator()->create();

    Livewire::test(VolunteerPasswordsPage::class)
        ->assertCanSeeTableRecords([$volunteer])
        ->assertCanNotSeeTableRecords([$staff]);
});

it('is open to the roles that may read volunteer accounts only', function (Role $role, bool $canAccess): void {
    actingAs(Support::userWithRole($role));

    expect(VolunteerPasswordsPage::canAccess())->toBe($canAccess);
})->with([
    'admin' => [Role::Admin, true],
    'super admin' => [Role::SuperAdmin, true],
    'organizer' => [Role::Organizer, false],
    'publication staff' => [Role::Publication, false],
]);
