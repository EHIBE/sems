<?php

declare(strict_types=1);

use App\Features\Health\DTOs\BackupArchiveData;
use App\Features\Health\Enums\BackupScope;
use App\Features\Health\Filament\Jpg\Pages\BackupPage;
use App\Features\Health\Jobs\RunBackupJob;
use App\Features\Health\Support\HealthCacheKeys;
use App\Features\Health\Tests\Support\AuditRows;
use App\Features\Health\Tests\Support\FixedSettings;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\Users;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingsReader;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\instance;

beforeEach(function (): void {
    HealthWorld::freezeClock();
    Filament::setCurrentPanel('jpg');
    Storage::fake('backups');
});

/**
 * @return Testable<BackupPage>
 */
function healthBackupPage(): Testable
{
    return Livewire::test(BackupPage::class);
}

it('registers the page in the JPG panel only', function (): void {
    expect(Route::has('filament.jpg.pages.backups'))->toBeTrue()
        ->and(Route::has('filament.ssg.pages.backups'))->toBeFalse()
        ->and(Route::has('filament.coa.pages.backups'))->toBeFalse()
        ->and(Route::has('filament.tvp.pages.backups'))->toBeFalse();
});

it('serves the page to the JPG administrator only', function (Role $role, int $status): void {
    actingAs(Users::with($role));

    get('/jpg/backups')->assertStatus($status);
})->with([
    'jpg_admin' => [Role::JpgAdmin, 200],
    'ssg_officer' => [Role::SsgOfficer, 403],
    'coa_member' => [Role::CoaMember, 403],
    'tvp_staff' => [Role::TvpStaff, 403],
    'volunteer' => [Role::Volunteer, 403],
]);

it('sends a guest to the login page', function (): void {
    get('/jpg/backups')->assertRedirect('/jpg/login');
});

it('refuses the Livewire page to every role but the JPG administrator', function (Role $role): void {
    actingAs(Users::with($role));

    healthBackupPage()->assertForbidden();
})->with([Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('shows the backup disk with its newest backup and the count kept', function (): void {
    Storage::disk('backups')->put('trackbase-uss/2026-12-14-05-30-00.zip', 'abcdef');
    Storage::disk('backups')->put('trackbase-uss/2026-12-13-05-30-00.zip', 'abcdef');
    actingAs(Users::with(Role::JpgAdmin));

    healthBackupPage()
        ->assertOk()
        ->assertSee('backups')
        ->assertSee('Reachable')
        ->assertSee('14 Dec 2026 13:30')
        ->assertSee('Backups kept');
});

it('shows a disk without any backup as reachable with none', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    healthBackupPage()->assertSee('Reachable')->assertSee('None');
});

it('describes the nightly schedule while the frequent flag is off', function (): void {
    instance(SettingsReader::class, FixedSettings::frequentBackups(false));
    actingAs(Users::with(Role::JpgAdmin));

    healthBackupPage()
        ->assertSee('A full backup runs every night.')
        ->assertSee('Turn on the frequent backup flag')
        ->assertSee('No backup is waiting on the queue.');
});

it('describes the frequent schedule while the flag is on', function (): void {
    instance(SettingsReader::class, FixedSettings::frequentBackups(true));
    actingAs(Users::with(Role::JpgAdmin));

    healthBackupPage()->assertSee('backed up every 15 minutes');
});

it('queues a full backup from the run backup action and audits it', function (): void {
    Bus::fake();
    $admin = Users::with(Role::JpgAdmin);
    actingAs($admin);

    healthBackupPage()
        ->callAction('runBackup')
        ->assertNotified('Backup queued')
        ->assertSee('has not finished yet');

    Bus::assertDispatched(RunBackupJob::class, static fn (RunBackupJob $job): bool => $job->scope === BackupScope::Full);

    $rows = AuditRows::all('backup.triggered');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($admin->toActorData()->id)
        ->and($rows[0]['after'])->toBe(['scope' => 'full']);
});

it('queues a database only backup from its own action', function (): void {
    Bus::fake();
    actingAs(Users::with(Role::JpgAdmin));

    healthBackupPage()->callAction('runDatabaseBackup')->assertNotified('Backup queued');

    Bus::assertDispatched(RunBackupJob::class, static fn (RunBackupJob $job): bool => $job->scope === BackupScope::Database);
});

it('tells the administrator when a backup is already queued', function (): void {
    Bus::fake();
    actingAs(Users::with(Role::JpgAdmin));

    $page = healthBackupPage();
    $page->callAction('runBackup')->assertNotified('Backup queued');
    $page->callAction('runDatabaseBackup')->assertNotified('Validation failed');

    Bus::assertDispatchedTimes(RunBackupJob::class, 1);

    expect(AuditRows::count('backup.triggered'))->toBe(1);
});

it('links to the system settings page where the frequent flag lives', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    healthBackupPage()->assertActionHasUrl('systemSettings', route('filament.jpg.pages.system-settings'));
});

it('stops a forged backup once the user is no longer a JPG administrator', function (): void {
    Bus::fake();
    $admin = UserFactory::new()->jpgAdmin()->createOne();
    actingAs($admin);

    $page = healthBackupPage();
    $admin->role = Role::SsgOfficer;

    expect(static fn () => $page->call('mountAction', 'runBackup')->call('callMountedAction'))->toThrow(InvalidArgumentException::class)
        ->and(Cache::has(HealthCacheKeys::BACKUP_REQUESTED))->toBeFalse()
        ->and(AuditRows::count('backup.triggered'))->toBe(0);

    Bus::assertNotDispatched(RunBackupJob::class);
});

it('refreshes itself every thirty seconds', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    healthBackupPage()->assertSeeHtml('wire:poll.30s');
});

it('tells the administrator that production needs an archive password before it queues a backup', function (): void {
    Bus::fake();
    instance(BackupArchiveData::class, new BackupArchiveData(isProduction: true, hasPassword: false));
    actingAs(Users::with(Role::JpgAdmin));

    healthBackupPage()
        ->callAction('runBackup')
        ->assertNotified('Validation failed')
        ->assertDontSee('has not finished yet');

    Bus::assertNotDispatched(RunBackupJob::class);

    expect(AuditRows::count('backup.triggered'))->toBe(0)
        ->and(Cache::has(HealthCacheKeys::BACKUP_REQUESTED))->toBeFalse();
});
