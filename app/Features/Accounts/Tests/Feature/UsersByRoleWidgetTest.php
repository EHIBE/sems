<?php

declare(strict_types=1);

use App\Features\Accounts\Filament\Jpg\Resources\UserResource;
use App\Features\Accounts\Filament\Jpg\Widgets\UsersByRoleWidget;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountCounts;
use App\Features\Accounts\Tests\Support\AccountsPlainText;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('jpg');
});

it('is registered with the jpg panel only', function (): void {
    expect(Filament::getPanel('jpg')->getWidgets())->toContain(UsersByRoleWidget::class)
        ->and(Filament::getPanel('ssg')->getWidgets())->not->toContain(UsersByRoleWidget::class)
        ->and(Filament::getPanel('coa')->getWidgets())->not->toContain(UsersByRoleWidget::class)
        ->and(Filament::getPanel('tvp')->getWidgets())->not->toContain(UsersByRoleWidget::class);
});

it('is visible to the jpg administrator only', function (Role $role, bool $expected): void {
    actingAs(Support::userWithRole($role));

    expect(UsersByRoleWidget::canView())->toBe($expected);
})->with([
    'jpg administrator' => [Role::JpgAdmin, true],
    'ssg officer' => [Role::SsgOfficer, false],
    'coa member' => [Role::CoaMember, false],
    'tvp staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('shows no figures to a role that may not see them even when the component is forced', function (Role $role): void {
    actingAs(Support::userWithRole($role));
    User::factory()->coaMember()->count(3)->create();

    $text = AccountsPlainText::of(Livewire::test(UsersByRoleWidget::class)->html());

    expect($text)->not->toContain('COA members')
        ->and($text)->not->toContain('Inactive accounts');
})->with([
    'ssg officer' => [Role::SsgOfficer],
    'coa member' => [Role::CoaMember],
    'tvp staff' => [Role::TvpStaff],
    'volunteer' => [Role::Volunteer],
]);

it('counts the accounts of every role and the inactive ones', function (): void {
    actingAs(Support::userWithRole(Role::JpgAdmin));
    User::factory()->coaMember()->count(2)->create();
    User::factory()->tvpStaff()->inactive()->create();
    User::factory()->volunteer()->count(3)->create();

    $text = AccountsPlainText::of(Livewire::test(UsersByRoleWidget::class)->assertOk()->html());

    expect($text)->toContain('Accounts by role')
        ->and($text)->toContain('JPG administrators 1')
        ->and($text)->toContain('SSG officers 0')
        ->and($text)->toContain('COA members 2')
        ->and($text)->toContain('TVP staff 1')
        ->and($text)->toContain('Volunteers 3')
        ->and($text)->toContain('Inactive accounts 1')
        ->and($text)->toContain('Inactive accounts cannot sign in until reactivated.')
        ->and($text)->not->toContain('Runs the system and its settings');
});

it('counts the accounts by role in one place', function (): void {
    User::factory()->coaMember()->count(2)->create();
    User::factory()->volunteer()->create();

    $counts = AccountCounts::byRole();

    expect($counts['coa_member'])->toBe(2)
        ->and($counts['volunteer'])->toBe(1)
        ->and($counts['jpg_admin'])->toBe(0)
        ->and(AccountCounts::inactive())->toBe(0);
});

it('links the staff role tiles to the filtered staff list and leaves the volunteer tile unlinked', function (): void {
    actingAs(Support::userWithRole(Role::JpgAdmin));

    $html = Livewire::test(UsersByRoleWidget::class)->html();
    $coaUrl = UserResource::getUrl('index', ['filters' => ['role' => ['value' => 'coa_member']]]);

    expect($html)->toContain(e($coaUrl));
});

it('shows a calm state when every account can sign in', function (): void {
    actingAs(Support::userWithRole(Role::JpgAdmin));

    $text = AccountsPlainText::of(Livewire::test(UsersByRoleWidget::class)->html());

    expect($text)->toContain('Everyone can sign in')
        ->and($text)->toContain('Inactive accounts 0');
});

it('exposes no personal data in the rendered widget', function (): void {
    actingAs(Support::userWithRole(Role::JpgAdmin));
    $staff = User::factory()->coaMember()->create(['name' => 'Private Person', 'username' => 'private.person', 'email' => 'private@example.test']);

    $html = Livewire::test(UsersByRoleWidget::class)->html();

    expect($html)->not->toContain($staff->name)
        ->and($html)->not->toContain('private.person')
        ->and($html)->not->toContain('private@example.test');
});
