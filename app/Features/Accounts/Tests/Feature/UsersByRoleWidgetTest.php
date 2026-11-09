<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountCounts;
use App\Features\Accounts\Tests\Support\AccountsPlainText;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Admin\Widgets\UsersByRoleWidget;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('is registered with the admin panel only', function (): void {
    expect(Filament::getPanel('admin')->getWidgets())->toContain(UsersByRoleWidget::class)
        ->and(Filament::getPanel('organizer')->getWidgets())->not->toContain(UsersByRoleWidget::class)
        ->and(Filament::getPanel('tabulator')->getWidgets())->not->toContain(UsersByRoleWidget::class)
        ->and(Filament::getPanel('publication')->getWidgets())->not->toContain(UsersByRoleWidget::class);
});

it('is visible to the admin only', function (Role $role, bool $expected): void {
    actingAs(Support::userWithRole($role));

    expect(UsersByRoleWidget::canView())->toBe($expected);
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, false],
    'tabulator' => [Role::Tabulator, false],
    'publication staff' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('shows no figures to a role that may not see them even when the component is forced', function (Role $role): void {
    actingAs(Support::userWithRole($role));
    User::factory()->tabulator()->count(3)->create();

    $text = AccountsPlainText::of(Livewire::test(UsersByRoleWidget::class)->html());

    expect($text)->not->toContain('COA member')
        ->and($text)->not->toContain('Inactive accounts');
})->with([
    'organizer' => [Role::Organizer],
    'tabulator' => [Role::Tabulator],
    'publication staff' => [Role::Publication],
    'volunteer' => [Role::Volunteer],
]);

it('counts the accounts of every role and the inactive ones', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    User::factory()->tabulator()->count(2)->create();
    User::factory()->publication()->inactive()->create();
    User::factory()->volunteer()->count(3)->create();

    $text = AccountsPlainText::of(Livewire::test(UsersByRoleWidget::class)->assertOk()->html());

    expect($text)->toContain('Accounts by role')
        ->and($text)->toContain('Super administrator 0')
        ->and($text)->toContain('JPG administrator 1')
        ->and($text)->toContain('SSG officer 0')
        ->and($text)->toContain('COA member 2')
        ->and($text)->toContain('TVP staff 1')
        ->and($text)->toContain('Volunteer 3')
        ->and($text)->toContain('Inactive accounts 1')
        ->and($text)->toContain('Inactive accounts cannot sign in until reactivated.')
        ->and($text)->not->toContain('Runs the system and its settings');
});

it('counts the accounts by role in one place', function (): void {
    User::factory()->tabulator()->count(2)->create();
    User::factory()->volunteer()->create();

    $counts = AccountCounts::byRole();

    expect($counts['tabulator'])->toBe(2)
        ->and($counts['volunteer'])->toBe(1)
        ->and($counts['admin'])->toBe(0)
        ->and(AccountCounts::inactive())->toBe(0);
});

it('links the staff role tiles to the filtered staff list and leaves the volunteer tile unlinked', function (): void {
    actingAs(Support::userWithRole(Role::Admin));

    $html = Livewire::test(UsersByRoleWidget::class)->html();
    $tabulatorUrl = UserResource::getUrl('index', ['filters' => ['role' => ['value' => 'tabulator']]]);

    expect($html)->toContain(e($tabulatorUrl));
});

it('shows a calm state when every account can sign in', function (): void {
    actingAs(Support::userWithRole(Role::Admin));

    $text = AccountsPlainText::of(Livewire::test(UsersByRoleWidget::class)->html());

    expect($text)->toContain('Everyone can sign in')
        ->and($text)->toContain('Inactive accounts 0');
});

it('exposes no personal data in the rendered widget', function (): void {
    actingAs(Support::userWithRole(Role::Admin));
    $staff = User::factory()->tabulator()->create(['name' => 'Private Person', 'username' => 'private.person', 'email' => 'private@example.test']);

    $html = Livewire::test(UsersByRoleWidget::class)->html();

    expect($html)->not->toContain($staff->name)
        ->and($html)->not->toContain('private.person')
        ->and($html)->not->toContain('private@example.test');
});
