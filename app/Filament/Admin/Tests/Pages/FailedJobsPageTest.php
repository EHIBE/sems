<?php

declare(strict_types=1);

use App\Features\Health\Tests\Support\AuditRows;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\QueueRows;
use App\Features\Health\Tests\Support\Users;
use App\Filament\Admin\Pages\FailedJobsPage;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    HealthWorld::freezeClock();
    Filament::setCurrentPanel('admin');
});

/**
 * @return Testable<FailedJobsPage>
 */
function healthFailedJobsPage(): Testable
{
    return Livewire::test(FailedJobsPage::class);
}

it('registers the page in the JPG panel only', function (): void {
    expect(Route::has('filament.admin.pages.failed-jobs'))->toBeTrue()
        ->and(Route::has('filament.organizer.pages.failed-jobs'))->toBeFalse()
        ->and(Route::has('filament.tabulator.pages.failed-jobs'))->toBeFalse()
        ->and(Route::has('filament.publication.pages.failed-jobs'))->toBeFalse();
});

it('serves the page to the JPG administrator only', function (Role $role, int $status): void {
    actingAs(Users::with($role));

    get('/admin/failed-jobs')->assertStatus($status);
})->with([
    'admin' => [Role::Admin, 200],
    'organizer' => [Role::Organizer, 403],
    'tabulator' => [Role::Tabulator, 403],
    'publication' => [Role::Publication, 403],
    'volunteer' => [Role::Volunteer, 403],
]);

it('sends a guest to the login page', function (): void {
    get('/admin/failed-jobs')->assertRedirect('/admin/login');
});

it('refuses the Livewire page to every role but the JPG administrator', function (Role $role): void {
    actingAs(Users::with($role));

    healthFailedJobsPage()->assertForbidden();
})->with([Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('says so when no job has failed', function (): void {
    actingAs(Users::with(Role::Admin));

    healthFailedJobsPage()->assertOk()->assertSee('No failed jobs');
});

it('lists each failed job with its name, queue, time and first error line', function (): void {
    QueueRows::failed('uuid-1', failedAt: '2026-12-14 05:30:00', displayName: 'App\\Jobs\\SendReminder', queue: 'notifications');
    actingAs(Users::with(Role::Admin));

    healthFailedJobsPage()
        ->assertSee('App\\Jobs\\SendReminder')
        ->assertSee('notifications')
        ->assertSee('14 Dec 2026 13:30')
        ->assertSee('RuntimeException: The mailer refused the message')
        ->assertDontSee('Stack trace');
});

it('never renders the payload data of a job', function (): void {
    QueueRows::failed('uuid-1', secret: 'PIN-482913');
    actingAs(Users::with(Role::Admin));

    healthFailedJobsPage()->assertDontSee('PIN-482913');
});

it('encodes the names and errors it prints', function (): void {
    QueueRows::failed('uuid-1', displayName: '<script>alert(1)</script>', exception: '<img src=x onerror=alert(2)>');
    actingAs(Users::with(Role::Admin));

    healthFailedJobsPage()
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<img src=x onerror=alert(2)>')
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;');
});

it('pages through the failures, 25 to a page, newest first', function (): void {
    for ($number = 1; $number <= 27; $number++) {
        QueueRows::failed("uuid-{$number}", displayName: sprintf('App\\Jobs\\Job%02d', $number));
    }

    actingAs(Users::with(Role::Admin));

    healthFailedJobsPage()
        ->assertSee('App\\Jobs\\Job27')
        ->assertSee('App\\Jobs\\Job03')
        ->assertDontSee('App\\Jobs\\Job02')
        ->call('gotoPage', 2)
        ->assertSee('App\\Jobs\\Job02')
        ->assertSee('App\\Jobs\\Job01')
        ->assertDontSee('App\\Jobs\\Job27');
});

it('puts a failed job back on the queue from the retry action and audits it', function (): void {
    $id = QueueRows::failed('uuid-retry', displayName: 'App\\Jobs\\SendReminder');
    QueueRows::failed('uuid-other', displayName: 'App\\Jobs\\Other');
    $admin = Users::with(Role::Admin);
    actingAs($admin);

    healthFailedJobsPage()
        ->assertSee('App\\Jobs\\SendReminder')
        ->callAction(TestAction::make('retry')->table((string) $id))
        ->assertNotified('Job put back on the queue')
        ->assertDontSee('App\\Jobs\\SendReminder')
        ->assertSee('App\\Jobs\\Other');

    $rows = AuditRows::all('job.retried');

    expect(QueueRows::failures())->toBe(1)
        ->and(QueueRows::jobs())->toBe(1)
        ->and($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($admin->toActorData()->id)
        ->and($rows[0]['subject_type'])->toBe('failed_job')
        ->and($rows[0]['subject_id'])->toBe($id)
        ->and($rows[0]['after']['uuid'] ?? null)->toBe('uuid-retry');
});

it('does nothing for a forged retry of a job that is not in the list', function (): void {
    QueueRows::failed('uuid-1');
    actingAs(Users::with(Role::Admin));

    $page = healthFailedJobsPage();
    $page->call('mountAction', 'retry', [], ['table' => true, 'recordKey' => '9999']);
    $page->call('callMountedAction');

    expect(AuditRows::count('job.retried'))->toBe(0)
        ->and(QueueRows::failures())->toBe(1)
        ->and(QueueRows::jobs())->toBe(0);
});

it('stops a forged retry once the user is no longer a JPG administrator', function (): void {
    $id = QueueRows::failed('uuid-retry');
    $admin = UserFactory::new()->admin()->createOne();
    actingAs($admin);

    $page = healthFailedJobsPage();
    $admin->role = Role::Organizer;

    expect(static function () use ($page, $id): void {
        $page->call('mountAction', 'retry', [], ['table' => true, 'recordKey' => (string) $id]);
        $page->call('callMountedAction');
    })->toThrow(InvalidArgumentException::class);

    expect(QueueRows::failures())->toBe(1)
        ->and(QueueRows::jobs())->toBe(0)
        ->and(DB::table('audit_log')->count())->toBe(0);
});

it('refreshes itself every thirty seconds', function (): void {
    actingAs(Users::with(Role::Admin));

    healthFailedJobsPage()->assertSeeHtml('wire:poll.30s');
});
