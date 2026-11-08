<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogEntries as AdminListAuditLogEntries;
use App\Filament\Tabulator\Resources\AuditLogs\Pages\ListAuditLogEntries as TabulatorListAuditLogEntries;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Filters\SelectFilter;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

function auditFilterSignIn(string $panel, Role $role): void
{
    $factory = User::factory();
    $user = match ($role) {
        Role::SuperAdmin => $factory->superAdmin()->create(),
        Role::Admin => $factory->admin()->create(),
        Role::Tabulator => $factory->tabulator()->create(),
        Role::Organizer => $factory->organizer()->create(),
        Role::Publication => $factory->publication()->create(),
        Role::Volunteer => $factory->volunteer()->create(),
    };

    actingAs($user);
    Filament::setCurrentPanel($panel);
}

/**
 * @return array<string, array{0: string, 1: class-string<ListRecords>, 2: Role}>
 */
function auditFilterPanels(): array
{
    return [
        'tabulator panel' => ['tabulator', TabulatorListAuditLogEntries::class, Role::Tabulator],
        'admin panel' => ['admin', AdminListAuditLogEntries::class, Role::Admin],
    ];
}

it('narrows the list to one action', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $approved = AuditEntries::create(['action' => AuditAction::ResultApproved]);
    $rejected = AuditEntries::create(['action' => AuditAction::ResultRejected]);

    Livewire::test($page)
        ->filterTable('action', 'result.approved')
        ->assertCanSeeTableRecords([$approved])
        ->assertCanNotSeeTableRecords([$rejected]);
})->with(auditFilterPanels());

it('narrows the list to one actor kind', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $byUser = AuditEntries::create(['actor_type' => ActorKind::User]);
    $byJudge = AuditEntries::create(['actor_type' => ActorKind::Judge]);
    $bySystem = AuditEntries::create(['actor_type' => ActorKind::System, 'actor_id' => null]);

    Livewire::test($page)
        ->filterTable('actor_type', 'judge')
        ->assertCanSeeTableRecords([$byJudge])
        ->assertCanNotSeeTableRecords([$byUser, $bySystem]);
})->with(auditFilterPanels());

it('narrows the list to one subject type', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $forVersion = AuditEntries::create(['subject_type' => AuditSubject::ResultVersion]);
    $forJudge = AuditEntries::create(['subject_type' => AuditSubject::Judge]);
    $withoutSubject = AuditEntries::create(['subject_type' => null, 'subject_id' => null]);

    Livewire::test($page)
        ->filterTable('subject_type', 'judge')
        ->assertCanSeeTableRecords([$forJudge])
        ->assertCanNotSeeTableRecords([$forVersion, $withoutSubject]);
})->with(auditFilterPanels());

it('narrows the list to one edition', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $firstEdition = AuditEntries::editionId('First edition');
    $secondEdition = AuditEntries::editionId('Second edition');
    $inFirst = AuditEntries::create(['edition_id' => $firstEdition]);
    $inSecond = AuditEntries::create(['edition_id' => $secondEdition]);
    $inNone = AuditEntries::create(['edition_id' => null]);

    Livewire::test($page)
        ->filterTable('edition', (string) $secondEdition)
        ->assertCanSeeTableRecords([$inSecond])
        ->assertCanNotSeeTableRecords([$inFirst, $inNone]);
})->with(auditFilterPanels());

it('narrows the list to entries that belong to no edition', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $edition = AuditEntries::editionId();
    $inEdition = AuditEntries::create(['edition_id' => $edition]);
    $inNone = AuditEntries::create(['edition_id' => null]);

    Livewire::test($page)
        ->filterTable('edition', 'none')
        ->assertCanSeeTableRecords([$inNone])
        ->assertCanNotSeeTableRecords([$inEdition]);
})->with(auditFilterPanels());

it('offers only the editions that appear in the audit log, plus no edition', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $used = AuditEntries::editionId('Used edition');
    $unused = AuditEntries::editionId('Unused edition');
    AuditEntries::create(['edition_id' => $used]);
    AuditEntries::create(['edition_id' => $used]);

    Livewire::test($page)->assertTableFilterExists('edition', function (SelectFilter $filter) use ($used, $unused): bool {
        $options = $filter->getOptions();

        return array_keys($options) === ['none', $used]
            && $options['none'] === 'No edition'
            && ! array_key_exists($unused, $options);
    });
})->with(auditFilterPanels());

it('offers every audit action in the action filter, grouped by its prefix', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);

    Livewire::test($page)->assertTableFilterExists('action', function (SelectFilter $filter): bool {
        $offered = [];

        foreach ($filter->getOptions() as $group => $actions) {
            if (! is_array($actions) || $actions === []) {
                return false;
            }

            foreach (array_keys($actions) as $action) {
                if (! str_starts_with((string) $action, strtolower(str_replace(' ', '_', (string) $group)).'.')) {
                    return false;
                }

                $offered[] = (string) $action;
            }
        }

        $expected = array_map(fn (AuditAction $action): string => $action->value, AuditAction::cases());
        sort($offered);
        sort($expected);

        return $offered === $expected;
    });
})->with(auditFilterPanels());

it('narrows the list to one subject id', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $match = AuditEntries::create(['subject_id' => 41]);
    $other = AuditEntries::create(['subject_id' => 410]);
    $none = AuditEntries::create(['subject_type' => null, 'subject_id' => null]);

    Livewire::test($page)
        ->filterTable('subject_id', ['subject_id' => '41'])
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other, $none]);
})->with(auditFilterPanels());

it('ignores a subject id that is not a positive whole number', function (string $panel, string $page, Role $role, string $typed): void {
    auditFilterSignIn($panel, $role);
    $first = AuditEntries::create(['subject_id' => 1]);
    $second = AuditEntries::create(['subject_id' => 2]);

    Livewire::test($page)
        ->filterTable('subject_id', ['subject_id' => $typed])
        ->assertCanSeeTableRecords([$first, $second]);
})->with(auditFilterPanels())->with(['12abc', '0', '-3', '1.5', '1 OR 1=1']);

it('narrows the list to the days chosen in Asia/Manila', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $lateDayBefore = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-10 15:30:00', 'UTC')]);
    $startOfDay = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-10 16:00:00', 'UTC')]);
    $endOfDay = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-11 15:59:59', 'UTC')]);
    $nextDay = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-11 16:00:00', 'UTC')]);

    Livewire::test($page)
        ->filterTable('occurred_at', ['from' => '2026-12-11', 'until' => '2026-12-11'])
        ->assertCanSeeTableRecords([$startOfDay, $endOfDay])
        ->assertCanNotSeeTableRecords([$lateDayBefore, $nextDay]);
})->with(auditFilterPanels());

it('accepts a date range with only one end', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $early = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-10 01:00:00', 'UTC')]);
    $late = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-12 01:00:00', 'UTC')]);

    Livewire::test($page)
        ->filterTable('occurred_at', ['from' => '2026-12-11', 'until' => null])
        ->assertCanSeeTableRecords([$late])
        ->assertCanNotSeeTableRecords([$early])
        ->filterTable('occurred_at', ['from' => null, 'until' => '2026-12-11'])
        ->assertCanSeeTableRecords([$early])
        ->assertCanNotSeeTableRecords([$late]);
})->with(auditFilterPanels());

it('ignores a date that is not a real calendar day', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $first = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-10 01:00:00', 'UTC')]);
    $second = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-12 01:00:00', 'UTC')]);

    Livewire::test($page)
        ->filterTable('occurred_at', ['from' => 'not-a-date', 'until' => '2026-02-31'])
        ->assertCanSeeTableRecords([$first, $second])
        ->filterTable('occurred_at', ['from' => ['2026-12-11'], 'until' => 20261211])
        ->assertCanSeeTableRecords([$first, $second]);
})->with(auditFilterPanels());

it('combines the filters so that an entry must match all of them', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $match = AuditEntries::create(['action' => AuditAction::ResultApproved, 'actor_type' => ActorKind::User, 'subject_id' => 5]);
    $wrongAction = AuditEntries::create(['action' => AuditAction::ResultRejected, 'actor_type' => ActorKind::User, 'subject_id' => 5]);
    $wrongActor = AuditEntries::create(['action' => AuditAction::ResultApproved, 'actor_type' => ActorKind::Judge, 'subject_id' => 5]);
    $wrongSubject = AuditEntries::create(['action' => AuditAction::ResultApproved, 'actor_type' => ActorKind::User, 'subject_id' => 6]);

    Livewire::test($page)
        ->filterTable('action', 'result.approved')
        ->filterTable('actor_type', 'user')
        ->filterTable('subject_id', ['subject_id' => '5'])
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$wrongAction, $wrongActor, $wrongSubject]);
})->with(auditFilterPanels());

it('shows every entry again after the filters are reset', function (string $panel, string $page, Role $role): void {
    auditFilterSignIn($panel, $role);
    $approved = AuditEntries::create(['action' => AuditAction::ResultApproved]);
    $rejected = AuditEntries::create(['action' => AuditAction::ResultRejected]);

    Livewire::test($page)
        ->filterTable('action', 'result.approved')
        ->assertCanNotSeeTableRecords([$rejected])
        ->resetTableFilters()
        ->assertCanSeeTableRecords([$approved, $rejected]);
})->with(auditFilterPanels());
