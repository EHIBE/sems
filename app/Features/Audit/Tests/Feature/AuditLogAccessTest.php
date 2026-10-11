<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Audit\Filament\Coa\Resources\AuditLogResource as CoaAuditLogResource;
use App\Features\Audit\Filament\Coa\Resources\AuditLogResource\Pages\ListAuditLogEntries as CoaListAuditLogEntries;
use App\Features\Audit\Filament\Jpg\Resources\AuditLogResource as JpgAuditLogResource;
use App\Features\Audit\Filament\Jpg\Resources\AuditLogResource\Pages\ListAuditLogEntries as JpgListAuditLogEntries;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

function auditAccessUser(Role $role): User
{
    $factory = User::factory();

    return match ($role) {
        Role::JpgAdmin => $factory->jpgAdmin()->create(),
        Role::SsgOfficer => $factory->ssgOfficer()->create(),
        Role::CoaMember => $factory->coaMember()->create(),
        Role::TvpStaff => $factory->tvpStaff()->create(),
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
        'coa panel' => ['coa', CoaListAuditLogEntries::class, Role::CoaMember],
        'jpg panel' => ['jpg', JpgListAuditLogEntries::class, Role::JpgAdmin],
    ];
}

/**
 * @return array<string, array{0: string, 1: class-string, 2: Role}>
 */
function auditAccessDeniedPageRoles(): array
{
    $rows = [];

    foreach (auditAccessPanels() as $panelName => [$panel, $page]) {
        foreach ([Role::SsgOfficer, Role::TvpStaff, Role::Volunteer] as $role) {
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

    foreach (['coa' => Role::CoaMember, 'jpg' => Role::JpgAdmin] as $panel => $owner) {
        foreach (Role::cases() as $role) {
            if ($role !== $owner) {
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
    'coa panel' => ['coa', CoaListAuditLogEntries::class],
    'jpg panel' => ['jpg', JpgListAuditLogEntries::class],
]);

it('serves the audit log page to the role that owns the panel', function (string $panel, Role $role): void {
    actingAs(auditAccessUser($role));

    get('/'.$panel.'/audit-log')->assertOk();
})->with([
    'coa panel' => ['coa', Role::CoaMember],
    'jpg panel' => ['jpg', Role::JpgAdmin],
]);

it('keeps every other role out of the audit log page of a panel', function (string $panel, Role $role): void {
    actingAs(auditAccessUser($role));

    get('/'.$panel.'/audit-log')->assertForbidden();
})->with(auditAccessCrossPanelRoles());

it('keeps a deactivated COA member out of the audit log page', function (): void {
    actingAs(User::factory()->coaMember()->inactive()->create());

    get('/coa/audit-log')->assertForbidden();
});

it('sends a guest to the login of the panel instead of the audit log', function (string $panel): void {
    get('/'.$panel.'/audit-log')->assertRedirect('/'.$panel.'/login');
})->with(['coa', 'jpg']);

it('registers the audit log resource in the COA and JPG panels only', function (): void {
    expect(auditAccessPanelResources('coa'))->toContain(CoaAuditLogResource::class);
    expect(auditAccessPanelResources('coa'))->not->toContain(JpgAuditLogResource::class);
    expect(auditAccessPanelResources('jpg'))->toContain(JpgAuditLogResource::class);
    expect(auditAccessPanelResources('jpg'))->not->toContain(CoaAuditLogResource::class);
    expect(auditAccessPanelResources('ssg'))->not->toContain(CoaAuditLogResource::class, JpgAuditLogResource::class);
    expect(auditAccessPanelResources('tvp'))->not->toContain(CoaAuditLogResource::class, JpgAuditLogResource::class);
});
