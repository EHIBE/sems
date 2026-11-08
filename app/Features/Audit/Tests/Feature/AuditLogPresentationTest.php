<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Filament\Admin\Resources\AuditLogs\AuditLogResource as AdminAuditLogResource;
use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogEntries as AdminListAuditLogEntries;
use App\Filament\Components\Labels\AuditLogLabels;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Tabulator\Resources\AuditLogs\AuditLogResource as TabulatorAuditLogResource;
use App\Filament\Tabulator\Resources\AuditLogs\Pages\ListAuditLogEntries as TabulatorListAuditLogEntries;
use App\Shared\Audit\AuditAction;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

function auditPresentationSignIn(string $panel, Role $role): void
{
    $factory = User::factory();
    $user = $role === Role::Admin ? $factory->admin()->create() : $factory->tabulator()->create();

    actingAs($user);
    Filament::setCurrentPanel($panel);
}

it('puts the audit log in the System navigation group of both panels', function (): void {
    expect(AdminAuditLogResource::getNavigationGroup())->toBe(PanelNavigationGroup::System)
        ->and(AdminAuditLogResource::getNavigationSort())->toBe(80)
        ->and(TabulatorAuditLogResource::getNavigationGroup())->toBe(PanelNavigationGroup::System)
        ->and(TabulatorAuditLogResource::getNavigationSort())->toBe(80);
});

it('gives every audit action a readable label, a colour and an icon', function (): void {
    $colours = ['primary', 'info', 'success', 'warning', 'danger', 'gray'];

    foreach (AuditAction::cases() as $action) {
        expect(AuditLogLabels::action($action))->toMatch('/^[A-Z][A-Za-z ]+$/')
            ->and($colours)->toContain(AuditLogLabels::actionColor($action))
            ->and(AuditLogLabels::actionIcon($action))->toBeInstanceOf(Heroicon::class);
    }
});

it('spells COA in capitals in an action label', function (): void {
    expect(AuditLogLabels::action(AuditAction::JudgeScoresEnteredByTabulator))->toBe('Judge scores entered by COA')
        ->and(AuditLogLabels::action(AuditAction::ResultApproved))->toBe('Result approved')
        ->and(AuditLogLabels::action(AuditAction::PointsTableUpdated))->toBe('Points table updated');
});

it('colours a decision by what it means', function (): void {
    expect(AuditLogLabels::actionColor(AuditAction::ResultApproved))->toBe('success')
        ->and(AuditLogLabels::actionColor(AuditAction::ResultRejected))->toBe('danger')
        ->and(AuditLogLabels::actionColor(AuditAction::AuthDenied))->toBe('danger')
        ->and(AuditLogLabels::actionColor(AuditAction::SettingsUpdated))->toBe('gray');
});

it('labels each actor kind', function (): void {
    expect(AuditLogLabels::actorKind(ActorKind::User))->toBe('User')
        ->and(AuditLogLabels::actorKind(ActorKind::Judge))->toBe('Judge')
        ->and(AuditLogLabels::actorKind(ActorKind::System))->toBe('System');
});

it('shows the action label under the raw action code and the actor kind badge in the list', function (string $panel, string $page, Role $role): void {
    auditPresentationSignIn($panel, $role);
    AuditEntries::create(['actor_type' => ActorKind::Judge, 'actor_id' => 7, 'action' => AuditAction::JudgeLocked]);

    Livewire::test($page)
        ->assertSeeText('Judge locked')
        ->assertSeeText('judge.locked')
        ->assertSeeText('Judge')
        ->assertSeeText('judge #7');
})->with([
    'tabulator panel' => ['tabulator', TabulatorListAuditLogEntries::class, Role::Tabulator],
    'admin panel' => ['admin', AdminListAuditLogEntries::class, Role::Admin],
]);

it('groups the filters under When and what, and Who and where', function (string $panel, string $page, Role $role): void {
    auditPresentationSignIn($panel, $role);

    Livewire::test($page)
        ->assertSeeText('When and what')
        ->assertSeeText('Who and where');
})->with([
    'tabulator panel' => ['tabulator', TabulatorListAuditLogEntries::class, Role::Tabulator],
    'admin panel' => ['admin', AdminListAuditLogEntries::class, Role::Admin],
]);

it('says what an empty audit log holds', function (string $panel, string $page, Role $role): void {
    auditPresentationSignIn($panel, $role);

    Livewire::test($page)
        ->assertSeeText('No audit entries match')
        ->assertSeeText('Every state change and every denied privileged attempt is recorded here, newest first.');
})->with([
    'tabulator panel' => ['tabulator', TabulatorListAuditLogEntries::class, Role::Tabulator],
    'admin panel' => ['admin', AdminListAuditLogEntries::class, Role::Admin],
]);

it('opens an entry in titled sections with the action label and code', function (string $panel, string $page, Role $role): void {
    auditPresentationSignIn($panel, $role);
    $entry = AuditEntries::create(['action' => AuditAction::ResultRejected, 'reason' => 'Sheet unreadable.']);

    Livewire::test($page)
        ->mountTableAction('view', $entry)
        ->assertMountedActionModalSee([
            'What happened',
            'Who and what it touched',
            'Request',
            'Result rejected',
            'result.rejected',
            'Sheet unreadable.',
        ]);
})->with([
    'tabulator panel' => ['tabulator', TabulatorListAuditLogEntries::class, Role::Tabulator],
    'admin panel' => ['admin', AdminListAuditLogEntries::class, Role::Admin],
]);
