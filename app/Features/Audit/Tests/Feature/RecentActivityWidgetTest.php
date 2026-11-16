<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Filament\Admin\Resources\AuditLogs\AuditLogResource;
use App\Filament\Admin\Widgets\RecentActivityWidget;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

function recentActivityUser(Role $role): User
{
    $factory = User::factory();

    return match ($role) {
        Role::SuperAdmin => $factory->superAdmin()->create(),
        Role::Admin => $factory->admin()->create(),
        Role::Organizer => $factory->organizer()->create(),
        Role::Tabulator => $factory->tabulator()->create(),
        Role::Publication => $factory->publication()->create(),
        Role::Volunteer => $factory->volunteer()->create(),
    };
}

/**
 * @return Testable<RecentActivityWidget>
 */
function recentActivityWidget(Role $role = Role::Admin): Testable
{
    actingAs(recentActivityUser($role));
    Filament::setCurrentPanel('admin');

    return Livewire::test(RecentActivityWidget::class);
}

it('shows the eight latest entries newest first', function (): void {
    $first = CarbonImmutable::parse('2026-12-11 00:00:00', 'UTC');
    $entries = collect(range(1, 10))
        ->map(fn (int $minute): AuditLogEntry => AuditEntries::create(['occurred_at' => $first->addMinutes($minute)]))
        ->reverse()
        ->values();

    recentActivityWidget()
        ->assertOk()
        ->assertSee('Recent activity')
        ->assertCanSeeTableRecords($entries->take(8)->all(), inOrder: true)
        ->assertCanNotSeeTableRecords($entries->slice(8)->all());
});

it('shows the action label, subject type, actor kind and time in Asia/Manila', function (): void {
    AuditEntries::create([
        'occurred_at' => CarbonImmutable::parse('2026-12-10 16:30:00', 'UTC'),
        'actor_type' => ActorKind::Judge,
        'actor_id' => 7,
        'action' => AuditAction::JudgeScoresEnteredByTabulator,
        'subject_type' => AuditSubject::JudgeAssignment,
        'subject_id' => 41,
    ]);

    recentActivityWidget()
        ->assertSee('Judge scores entered by COA')
        ->assertSee('Judge assignment')
        ->assertSee('Judge')
        ->assertSee('11 Dec, 00:30');
});

it('says no subject for an entry without one', function (): void {
    AuditEntries::create([
        'actor_type' => ActorKind::System,
        'actor_id' => null,
        'action' => AuditAction::ReleaseRun,
        'subject_type' => null,
        'subject_id' => null,
    ]);

    recentActivityWidget()->assertSee('Release run')->assertSee('No subject')->assertSee('System');
});

it('never shows an address, user agent, reason or recorded values', function (): void {
    AuditEntries::create([
        'ip' => '198.51.100.9',
        'user_agent' => 'PestBrowser/9.9',
        'reason' => 'Corrected after the photo review.',
        'before' => ['rank_1' => 'BC-before-marker'],
        'after' => ['rank_1' => 'CEAT-after-marker'],
    ]);

    recentActivityWidget()
        ->assertDontSee('198.51.100.9')
        ->assertDontSee('PestBrowser/9.9')
        ->assertDontSee('Corrected after the photo review.')
        ->assertDontSee('BC-before-marker')
        ->assertDontSee('CEAT-after-marker');
});

it('says so when nothing is recorded', function (): void {
    recentActivityWidget()
        ->assertSee('No activity recorded yet')
        ->assertSee('State changes and denied attempts appear here as soon as they are recorded.');
});

it('links to the audit log', function (): void {
    recentActivityWidget()
        ->assertSee('Open audit log')
        ->assertSeeHtml('href="'.AuditLogResource::getUrl().'"');
});

it('loads once without polling', function (): void {
    recentActivityWidget()->assertDontSeeHtml('wire:poll');
});

it('shows the widget to the JPG administrator only', function (Role $role, bool $allowed): void {
    actingAs(recentActivityUser($role));
    Filament::setCurrentPanel('admin');

    expect(RecentActivityWidget::canView())->toBe($allowed);
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, false],
    'tabulator' => [Role::Tabulator, false],
    'publication' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the widget to every other role', function (Role $role): void {
    actingAs(recentActivityUser($role));
    Filament::setCurrentPanel('admin');
    AuditEntries::create();

    Livewire::test(RecentActivityWidget::class)->assertForbidden();
})->with([Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('is registered in the JPG panel only', function (string $panel, bool $registered): void {
    expect(in_array(RecentActivityWidget::class, Filament::getPanel($panel)->getWidgets(), true))->toBe($registered);
})->with([
    'admin' => ['admin', true],
    'organizer' => ['organizer', false],
    'tabulator' => ['tabulator', false],
    'publication' => ['publication', false],
]);
