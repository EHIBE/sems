<?php

declare(strict_types=1);

use App\Features\Health\Filament\Jpg\Pages\BackupPage;
use App\Features\Health\Filament\Jpg\Pages\FailedJobsPage;
use App\Features\Health\Filament\Jpg\Pages\HealthPage;
use App\Features\Health\Filament\Jpg\Widgets\HealthSummaryWidget;
use App\Features\Health\Support\HealthCacheKeys;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\QueueRows;
use App\Features\Health\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    HealthWorld::freezeClock();
    Filament::setCurrentPanel('jpg');
    Storage::fake('backups');
});

/**
 * @return Testable<HealthSummaryWidget>
 */
function healthSummaryWidget(): Testable
{
    return Livewire::test(HealthSummaryWidget::class);
}

it('shows the queue, failed jobs, last backup and scheduler tiles', function (): void {
    Cache::forever(HealthCacheKeys::HEARTBEAT, HealthWorld::ago(30)->getTimestamp());
    actingAs(Users::with(Role::JpgAdmin));

    healthSummaryWidget()
        ->assertOk()
        ->assertSee('System health')
        ->assertSee(['Queue', 'Failed jobs', 'Last backup', 'Scheduler'])
        ->assertSee('0 waiting')
        ->assertSee('OK: nothing is waiting or running.')
        ->assertSee('None')
        ->assertSee('OK: no job has failed.')
        ->assertSee('No backup found')
        ->assertSee('Critical: no backup has run yet.')
        ->assertDontSee('backups:')
        ->assertSee('30 seconds ago');
});

it('shows the failure count and the latest failure time', function (): void {
    QueueRows::failed('uuid-1');
    QueueRows::failed('uuid-2');
    actingAs(Users::with(Role::JpgAdmin));

    healthSummaryWidget()
        ->assertSee('2 failed')
        ->assertSee('Critical')
        ->assertSee('Critical: the latest failure was 14 Dec 2026 13:00.');
});

it('makes a critical reading loud and leaves a healthy one quiet', function (): void {
    QueueRows::failed('uuid-1');
    actingAs(Users::with(Role::JpgAdmin));

    $html = healthSummaryWidget()->html();

    expect($html)->toContain('data-health-status="critical"')
        ->and($html)->toContain('bg-danger-50')
        ->and($html)->toContain('data-health-status="ok"');
});

it('leads the JPG dashboard', function (): void {
    expect(HealthSummaryWidget::getSort())->toBe(10);
});

it('shows the queue backlog', function (): void {
    QueueRows::waiting(HealthWorld::ago(60)->getTimestamp());
    QueueRows::waiting(HealthWorld::ago(30)->getTimestamp(), reservedAt: HealthWorld::ago(10)->getTimestamp());
    actingAs(Users::with(Role::JpgAdmin));

    healthSummaryWidget()
        ->assertSee('1 waiting')
        ->assertSee('OK: the oldest job has waited 1 min, 1 running.')
        ->assertDontSee('delayed');
});

it('says in plain words that a job has waited too long with nothing running', function (): void {
    QueueRows::waiting(HealthWorld::ago(5400)->getTimestamp());
    actingAs(Users::with(Role::JpgAdmin));

    healthSummaryWidget()
        ->assertSee('1 waiting')
        ->assertSee('Critical: the oldest job has waited 1 h 30 min and none is running.');
});

it('gives a long queue wait in days', function (): void {
    QueueRows::waiting(HealthWorld::ago(3 * 86400 + 600)->getTimestamp());
    actingAs(Users::with(Role::JpgAdmin));

    healthSummaryWidget()->assertSee('Critical: the oldest job has waited 3 days and none is running.');
});

it('shows the newest backup age once a backup exists', function (): void {
    Storage::disk('backups')->put('sems/2026-12-14-05-30-00.zip', 'abcdef');
    actingAs(Users::with(Role::JpgAdmin));

    healthSummaryWidget()
        ->assertDontSee('No backup found')
        ->assertSee('OK: a new backup is expected every night.')
        ->assertDontSee('backups:');
});

it('links each tile to its health page', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    healthSummaryWidget()
        ->assertSeeHtml('href="'.HealthPage::getUrl().'"')
        ->assertSeeHtml('href="'.FailedJobsPage::getUrl().'"')
        ->assertSeeHtml('href="'.BackupPage::getUrl().'"');
});

it('refreshes itself every thirty seconds', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    healthSummaryWidget()->assertSeeHtml('wire:poll.30s');
});

it('shows the tiles to the JPG administrator only', function (Role $role, bool $allowed): void {
    actingAs(Users::with($role));

    expect(HealthSummaryWidget::canView())->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, false],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the widget to every role but the JPG administrator', function (Role $role): void {
    actingAs(Users::with($role));

    healthSummaryWidget()->assertForbidden();
})->with([Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('refuses the widget to a guest', function (): void {
    expect(HealthSummaryWidget::canView())->toBeFalse();
});

it('is registered in the JPG panel only', function (string $panel, bool $registered): void {
    expect(in_array(HealthSummaryWidget::class, Filament::getPanel($panel)->getWidgets(), true))->toBe($registered);
})->with([
    'jpg' => ['jpg', true],
    'ssg' => ['ssg', false],
    'coa' => ['coa', false],
    'tvp' => ['tvp', false],
]);
