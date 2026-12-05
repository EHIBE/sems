<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Filament\Admin\Resources\AuditLogs\AuditLogResource as AdminAuditLogResource;
use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogEntries as AdminListAuditLogEntries;
use App\Filament\Tabulator\Resources\AuditLogs\AuditLogResource as TabulatorAuditLogResource;
use App\Filament\Tabulator\Resources\AuditLogs\Pages\ListAuditLogEntries as TabulatorListAuditLogEntries;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

function auditAccessUser(Role $role): User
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
 * @return array<int, class-string>
 */
function auditAccessPanelResources(string $panel): array
{
    $registered = Filament::getPanel($panel);

    return array_values($registered->getResources());
}

/**
 * @return array<string, array{0: string, 1: class-string, 2: Role}>
 */
function auditAccessPanels(): array
{
    return [
        'tabulator panel' => ['tabulator', TabulatorListAuditLogEntries::class, Role::Tabulator],
        'admin panel' => ['admin', AdminListAuditLogEntries::class, Role::Admin],
    ];
}

/**
 * @return array<string, array{0: string, 1: class-string, 2: Role}>
 */
function auditAccessDeniedPageRoles(): array
{
    $rows = [];

    foreach (auditAccessPanels() as $panelName => [$panel, $page]) {
        foreach ([Role::Organizer, Role::Publication, Role::Volunteer] as $role) {
            $rows[$role->value.' on the '.$panelName] = [$panel, $page, $role];
        }
    }

    return $rows;
}

/**
 * @return array<string, array{0: string, 1: Role}>
 */
function auditAccessCrossPanelRoles(): array
{
    $rows = [];

    foreach (['tabulator' => Role::Tabulator, 'admin' => Role::Admin] as $panel => $owner) {
        foreach (Role::cases() as $role) {
            if ($role !== $owner && ($owner !== Role::Admin || $role !== Role::SuperAdmin)) {
                $rows[$role->value.' on the '.$panel.' panel'] = [$panel, $role];
            }
        }
    }

    return $rows;
}

it('opens the audit log for the role that owns the panel', function (string $panel, string $page, Role $role): void {
    AuditEntries::create();
    actingAs(auditAccessUser($role));
    Filament::setCurrentPanel($panel);

    Livewire::test($page)->assertOk();
})->with(auditAccessPanels());

it('refuses the audit log to a role that may not read it', function (string $panel, string $page, Role $role): void {
    AuditEntries::create();
    actingAs(auditAccessUser($role));
    Filament::setCurrentPanel($panel);

    Livewire::test($page)->assertForbidden();
})->with(auditAccessDeniedPageRoles());

it('refuses the audit log to a guest', function (string $panel, string $page): void {
    AuditEntries::create();
    Filament::setCurrentPanel($panel);

    Livewire::test($page)->assertForbidden();
})->with([
    'tabulator panel' => ['tabulator', TabulatorListAuditLogEntries::class],
    'admin panel' => ['admin', AdminListAuditLogEntries::class],
]);

it('serves the audit log page to the role that owns the panel', function (string $panel, Role $role): void {
    actingAs(auditAccessUser($role));

    get('/'.$panel.'/audit-log')->assertOk();
})->with([
    'tabulator panel' => ['tabulator', Role::Tabulator],
    'admin panel' => ['admin', Role::Admin],
]);

it('keeps every other role out of the audit log page of a panel', function (string $panel, Role $role): void {
    actingAs(auditAccessUser($role));

    get('/'.$panel.'/audit-log')->assertForbidden();
})->with(auditAccessCrossPanelRoles());

it('keeps a deactivated COA member out of the audit log page', function (): void {
    actingAs(User::factory()->tabulator()->inactive()->create());

    get('/tabulator/audit-log')->assertForbidden();
});

it('sends a guest to the login of the panel instead of the audit log', function (string $panel): void {
    get('/'.$panel.'/audit-log')->assertRedirect('/'.$panel.'/login');
})->with(['tabulator', 'admin']);

it('registers the COA and JPG audit log resources in their own panels only and keeps them out of the SSG and TVP panels', function (): void {
    expect(auditAccessPanelResources('tabulator'))->toContain(TabulatorAuditLogResource::class);
    expect(auditAccessPanelResources('tabulator'))->not->toContain(AdminAuditLogResource::class);
    expect(auditAccessPanelResources('admin'))->toContain(AdminAuditLogResource::class);
    expect(auditAccessPanelResources('admin'))->not->toContain(TabulatorAuditLogResource::class);
    expect(auditAccessPanelResources('organizer'))->not->toContain(TabulatorAuditLogResource::class, AdminAuditLogResource::class);
    expect(auditAccessPanelResources('publication'))->not->toContain(TabulatorAuditLogResource::class, AdminAuditLogResource::class);
});
