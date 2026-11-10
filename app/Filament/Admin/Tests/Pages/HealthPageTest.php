<?php

declare(strict_types=1);

use App\Features\Health\DTOs\ReverbTargetData;
use App\Features\Health\Support\HealthCacheKeys;
use App\Features\Health\Tests\Support\AuditRows;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\LocalListener;
use App\Features\Health\Tests\Support\QueueRows;
use App\Features\Health\Tests\Support\Users;
use App\Filament\Admin\Pages\HealthPage;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\instance;

beforeEach(function (): void {
    HealthWorld::freezeClock();
    Filament::setCurrentPanel('admin');
});

/**
 * @return Testable<HealthPage>
 */
function healthPage(): Testable
{
    return Livewire::test(HealthPage::class);
}

it('registers the page in the JPG panel only', function (): void {
    expect(Route::has('filament.admin.pages.health'))->toBeTrue()
        ->and(Route::has('filament.organizer.pages.health'))->toBeFalse()
        ->and(Route::has('filament.tabulator.pages.health'))->toBeFalse()
        ->and(Route::has('filament.publication.pages.health'))->toBeFalse();
});

it('serves the page to the JPG administrator only', function (Role $role, int $status): void {
    actingAs(Users::with($role));

    get('/admin/health')->assertStatus($status);
})->with([
    'admin' => [Role::Admin, 200],
    'organizer' => [Role::Organizer, 403],
    'tabulator' => [Role::Tabulator, 403],
    'publication' => [Role::Publication, 403],
    'volunteer' => [Role::Volunteer, 403],
]);

it('sends a guest to the login page', function (): void {
    get('/admin/health')->assertRedirect('/admin/login');
});

it('refuses the Livewire page to every role but the JPG administrator', function (Role $role): void {
    actingAs(Users::with($role));

    healthPage()->assertForbidden();
})->with([Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('grants the page policy to the JPG administrator only', function (Role $role, bool $allowed): void {
    actingAs(Users::with($role));

    expect(HealthPage::canAccess())->toBe($allowed);
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, false],
    'tabulator' => [Role::Tabulator, false],
    'publication' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the page policy to a guest', function (): void {
    expect(HealthPage::canAccess())->toBeFalse();
});

it('shows the nine health cards with their values', function (): void {
    Cache::forever(HealthCacheKeys::HEARTBEAT, HealthWorld::ago(30)->getTimestamp());
    actingAs(Users::with(Role::Admin));

    healthPage()
        ->assertOk()
        ->assertSee([
            'Queue depth',
            'Failed jobs',
            'Scheduler',
            'Release lag',
            'Last release run',
            'Reverb',
            'Last backup',
            'Disk free',
            'Versions',
            '0 waiting',
            'None',
            '30 seconds ago',
            'No active edition',
            'Not in use',
            'No backup found',
            'PHP '.PHP_VERSION,
        ]);
});

it('shows a critical badge and the failure count when a job has failed', function (): void {
    QueueRows::failed('uuid-1');
    QueueRows::failed('uuid-2');
    actingAs(Users::with(Role::Admin));

    healthPage()
        ->assertSee('2 failed')
        ->assertSee('Critical')
        ->assertSee('Latest failure 14 Dec 2026 13:00');
});

it('refreshes itself every thirty seconds without probing Reverb', function (): void {
    actingAs(Users::with(Role::Admin));

    healthPage()->assertSeeHtml('wire:poll.30s');

    expect(Cache::has(HealthCacheKeys::REVERB_READING))->toBeFalse();
});

it('probes Reverb on the refresh action and shows the reading', function (): void {
    $listener = LocalListener::open();
    instance(ReverbTargetData::class, new ReverbTargetData('127.0.0.1', $listener->port(), true));
    $admin = Users::with(Role::Admin);
    actingAs($admin);

    $page = healthPage()->assertSee('Not checked');
    $page->callAction('refresh')->assertNotified('Reverb is reachable');
    $page->assertSee('Reachable');

    expect(Cache::has(HealthCacheKeys::REVERB_READING))->toBeTrue();

    $listener->close();
});

it('says so when the refresh action cannot reach Reverb', function (): void {
    $listener = LocalListener::open();
    $port = $listener->port();
    $listener->close();
    instance(ReverbTargetData::class, new ReverbTargetData('127.0.0.1', $port, true));
    actingAs(Users::with(Role::Admin));

    $page = healthPage();
    $page->callAction('refresh')->assertNotified('Reverb is not reachable');
    $page->assertSee('Unreachable');
});

it('links to the system settings page', function (): void {
    actingAs(Users::with(Role::Admin));

    healthPage()->assertActionHasUrl('systemSettings', route('filament.admin.pages.system-settings'));

    expect(Route::has('filament.admin.pages.system-settings'))->toBeTrue();
});

it('stops a forged refresh once the user is no longer a JPG administrator', function (): void {
    $listener = LocalListener::open();
    instance(ReverbTargetData::class, new ReverbTargetData('127.0.0.1', $listener->port(), true));
    $admin = UserFactory::new()->admin()->createOne();
    actingAs($admin);

    $page = healthPage();
    $admin->role = Role::Organizer;

    expect(static fn () => $page->call('mountAction', 'refresh')->call('callMountedAction'))->toThrow(InvalidArgumentException::class)
        ->and(Cache::has(HealthCacheKeys::REVERB_READING))->toBeFalse()
        ->and(AuditRows::count('auth.denied'))->toBe(0);

    $listener->close();
});
