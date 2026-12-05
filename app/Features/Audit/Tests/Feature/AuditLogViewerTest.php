<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogEntries as AdminListAuditLogEntries;
use App\Filament\Tabulator\Resources\AuditLogs\AuditLogResource as TabulatorAuditLogResource;
use App\Filament\Tabulator\Resources\AuditLogs\Pages\ListAuditLogEntries as TabulatorListAuditLogEntries;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

function auditViewerSignIn(string $panel, Role $role): User
{
    $factory = User::factory();
    $user = match ($role) {
        Role::SuperAdmin => $factory->superAdmin()->create(),
        Role::Admin => $factory->admin()->create(),
        Role::Organizer => $factory->organizer()->create(),
        Role::Tabulator => $factory->tabulator()->create(),
        Role::Publication => $factory->publication()->create(),
        Role::Volunteer => $factory->volunteer()->create(),
    };

    actingAs($user);
    Filament::setCurrentPanel($panel);

    return $user;
}

/**
 * @return array<string, array{0: string, 1: class-string<ListRecords>, 2: Role}>
 */
function auditViewerPanels(): array
{
    return [
        'tabulator panel' => ['tabulator', TabulatorListAuditLogEntries::class, Role::Tabulator],
        'admin panel' => ['admin', AdminListAuditLogEntries::class, Role::Admin],
    ];
}

/**
 * @return array<string, array{0: string, 1: class-string<ListRecords>, 2: Role}>
 */
function auditViewerTabulatorPanel(): array
{
    return ['tabulator panel' => ['tabulator', TabulatorListAuditLogEntries::class, Role::Tabulator]];
}

/**
 * @return Collection<int, AuditLogEntry>
 */
function auditViewerNewestFirst(int $count): Collection
{
    $first = CarbonImmutable::parse('2026-12-11 00:00:00', 'UTC');

    return collect(range(1, $count))
        ->map(fn (int $minute): AuditLogEntry => AuditEntries::create(['occurred_at' => $first->addMinutes($minute)]))
        ->reverse()
        ->values();
}

it('lists only rows of a tabulator, a volunteer or a judge in the tabulator panel, and every row in the admin panel', function (): void {
    $row = static fn (ActorKind $kind, ?int $actorId): AuditLogEntry => AuditEntries::create(['actor_type' => $kind, 'actor_id' => $actorId]);
    $tabulator = auditViewerSignIn('tabulator', Role::Tabulator);
    $shown = [
        $row(ActorKind::User, $tabulator->id),
        $row(ActorKind::User, User::factory()->volunteer()->create()->id),
        $row(ActorKind::Judge, 7),
    ];
    $hidden = [
        $row(ActorKind::User, User::factory()->organizer()->create()->id),
        $row(ActorKind::User, User::factory()->publication()->create()->id),
        $row(ActorKind::User, User::factory()->admin()->create()->id),
        $row(ActorKind::User, User::factory()->superAdmin()->create()->id),
        $row(ActorKind::User, 999),
        $row(ActorKind::System, null),
    ];

    Livewire::test(TabulatorListAuditLogEntries::class)
        ->assertCanSeeTableRecords($shown)
        ->assertCanNotSeeTableRecords($hidden)
        ->assertCountTableRecords(3)
        ->filterTable('actor_type', ActorKind::System->value)
        ->assertCountTableRecords(0);

    auditViewerSignIn('admin', Role::Admin);

    Livewire::test(AdminListAuditLogEntries::class)->assertCanSeeTableRecords([...$shown, ...$hidden]);
});

it('refuses the tabulator a row outside its scope opened by id', function (): void {
    auditViewerSignIn('tabulator', Role::Tabulator);
    $organizerRow = AuditEntries::create(['actor_id' => User::factory()->organizer()->create()->id]);
    $systemRow = AuditEntries::create(['actor_type' => ActorKind::System, 'actor_id' => null]);

    expect(TabulatorAuditLogResource::getViewAuthorizationResponse($organizerRow)->allowed())->toBeFalse()
        ->and(TabulatorAuditLogResource::getViewAuthorizationResponse($systemRow)->allowed())->toBeFalse()
        ->and(TabulatorAuditLogResource::getEloquentQuery()->whereKey([$organizerRow->id, $systemRow->id])->exists())->toBeFalse();
});

it('lists the audit log newest first', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $oldest = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-11 01:00:00', 'UTC')]);
    $newest = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-11 03:00:00', 'UTC')]);
    $middle = AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-11 02:00:00', 'UTC')]);

    Livewire::test($page)
        ->assertOk()
        ->assertCanSeeTableRecords([$newest, $middle, $oldest], true);
})->with(auditViewerPanels());

it('puts the entry written last first when two entries share a second', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $moment = CarbonImmutable::parse('2026-12-11 03:00:00', 'UTC');
    $written = AuditEntries::create(['occurred_at' => $moment]);
    $writtenLast = AuditEntries::create(['occurred_at' => $moment]);

    Livewire::test($page)->assertCanSeeTableRecords([$writtenLast, $written], true);
})->with(auditViewerPanels());

it('shows the time of an entry in Asia/Manila', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    AuditEntries::create(['occurred_at' => CarbonImmutable::parse('2026-12-10 16:30:00', 'UTC')]);

    Livewire::test($page)
        ->assertSeeText('2026-12-11 00:30:00')
        ->assertDontSeeText('2026-12-10 16:30:00');
})->with(auditViewerPanels());

it('shows actor, action, subject, edition and address without resolving any name', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $editionId = AuditEntries::editionId();
    AuditEntries::create([
        'edition_id' => $editionId,
        'actor_type' => ActorKind::Judge,
        'actor_id' => 7,
        'action' => AuditAction::JudgeLocked,
        'subject_type' => AuditSubject::Round,
        'subject_id' => 41,
        'ip' => '198.51.100.9',
    ]);
    AuditEntries::create([
        'actor_type' => ActorKind::Judge,
        'actor_id' => 8,
        'action' => AuditAction::ReleaseRun,
        'subject_type' => null,
        'subject_id' => null,
    ]);

    Livewire::test($page)
        ->assertSeeText('judge #7')
        ->assertSeeText('judge.locked')
        ->assertSeeText('round #41')
        ->assertSeeText('Edition #'.$editionId)
        ->assertSeeText('198.51.100.9')
        ->assertSeeText('judge #8')
        ->assertSeeText('release.run');
})->with(auditViewerPanels());

it('shortens a long reason in the list', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $reason = 'Correction because the posted sheet disagrees with the final ranking entered at the venue ending zzz-tail';
    AuditEntries::create(['reason' => $reason]);

    Livewire::test($page)
        ->assertSeeText(Str::limit($reason, 60))
        ->assertDontSeeText('zzz-tail');
})->with(auditViewerPanels());

it('encodes markup in the reason of an entry in the list', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    AuditEntries::create(['reason' => '<b>bold claim</b>']);

    Livewire::test($page)
        ->assertSeeHtml('&lt;b&gt;bold claim&lt;/b&gt;')
        ->assertDontSeeHtml('<b>bold claim</b>');
})->with(auditViewerPanels());

it('opens an entry to show before and after as readable pairs', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $entry = AuditEntries::create([
        'before' => ['rank_1' => 'BC', 'locked' => false],
        'after' => ['rank_1' => 'CEAT', 'locked' => true, 'notes' => ['photo' => 'received']],
        'reason' => 'Corrected after the photo review.',
        'user_agent' => 'PestBrowser/1.0',
    ]);

    Livewire::test($page)
        ->mountTableAction('view', $entry)
        ->assertMountedActionModalSee([
            'Audit entry #'.$entry->id,
            'rank_1',
            'BC',
            'CEAT',
            'false',
            'true',
            '{"photo":"received"}',
            'Corrected after the photo review.',
            'PestBrowser/1.0',
        ]);
})->with(auditViewerPanels());

it('says so when an entry recorded no before or after values', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $entry = AuditEntries::create(['before' => null, 'after' => null]);

    Livewire::test($page)
        ->mountTableAction('view', $entry)
        ->assertMountedActionModalSee('No values recorded');
})->with(auditViewerPanels());

it('shows the redacted marker instead of a secret in an opened entry', function (string $panel, string $page, Role $role): void {
    $viewer = auditViewerSignIn($panel, $role);
    AuditEntries::recorder(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::AccountPasswordReset,
        actor: $viewer->toActorData(),
        after: ['username' => 'vic', 'password' => 'Sup3r-Secret-Value'],
    ));
    $entry = AuditLogEntry::query()->sole();

    $component = Livewire::test($page)->mountTableAction('view', $entry);

    $component->assertMountedActionModalSee('[redacted]');
    $component->assertMountedActionModalDontSee('Sup3r-Secret-Value');
})->with(auditViewerPanels());

it('encodes markup in the user agent, reason and values of an opened entry', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $entry = AuditEntries::create([
        'user_agent' => '<script>alert("agent")</script>',
        'reason' => '<img src=x onerror=alert(1)>',
        'after' => ['note' => '<i>italic</i>'],
    ]);

    $component = Livewire::test($page)->mountTableAction('view', $entry);

    $component->assertMountedActionModalDontSeeHtml([
        '<script>alert("agent")</script>',
        '<img src=x onerror=alert(1)>',
        '<i>italic</i>',
    ]);
    $component->assertMountedActionModalSee([
        '<script>alert("agent")</script>',
        '<img src=x onerror=alert(1)>',
        '<i>italic</i>',
    ]);
})->with(auditViewerPanels());

it('shows 25 entries per page by default', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $entries = auditViewerNewestFirst(30);

    Livewire::test($page)
        ->assertCanSeeTableRecords($entries->take(25)->all())
        ->assertCanNotSeeTableRecords($entries->slice(25)->all());
})->with(auditViewerPanels());

it('lets the reader choose a page size of 50 or 100', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $entries = auditViewerNewestFirst(105);

    Livewire::test($page)
        ->set('tableRecordsPerPage', 50)
        ->assertCanSeeTableRecords($entries->take(50)->all())
        ->assertCanNotSeeTableRecords($entries->slice(50)->all())
        ->set('tableRecordsPerPage', 100)
        ->assertCanSeeTableRecords($entries->take(100)->all())
        ->assertCanNotSeeTableRecords($entries->slice(100)->all());
})->with(auditViewerTabulatorPanel());

it('caps a forged page size at 100 entries', function (string $panel, string $page, Role $role, int $forged): void {
    auditViewerSignIn($panel, $role);
    $entries = auditViewerNewestFirst(105);

    Livewire::test($page)
        ->set('tableRecordsPerPage', $forged)
        ->assertCanSeeTableRecords($entries->take(100)->all())
        ->assertCanNotSeeTableRecords($entries->slice(100)->all());
})->with(auditViewerTabulatorPanel())->with([100000, 101]);

it('falls back to 25 entries for a page size that is not a positive number', function (string $panel, string $page, Role $role, int|string $forged): void {
    auditViewerSignIn($panel, $role);
    $entries = auditViewerNewestFirst(30);

    Livewire::test($page)
        ->set('tableRecordsPerPage', $forged)
        ->assertCanSeeTableRecords($entries->take(25)->all())
        ->assertCanNotSeeTableRecords($entries->slice(25)->all());
})->with(auditViewerPanels())->with([0, 'abc', 'all']);

it('offers no way to create, change or delete an entry', function (string $panel, string $page, Role $role): void {
    auditViewerSignIn($panel, $role);
    $entry = AuditEntries::create();

    $component = Livewire::test($page)->assertTableActionExists('view');

    foreach (['create', 'edit', 'delete', 'forceDelete', 'restore', 'replicate'] as $action) {
        $component->assertTableActionDoesNotExist($action);
    }

    foreach (['delete', 'forceDelete', 'restore'] as $bulkAction) {
        $component->assertTableBulkActionDoesNotExist($bulkAction);
    }

    $livewire = $component->instance();
    assert($livewire instanceof ListRecords);
    $table = $livewire->getTable();
    $resource = $livewire::getResource();

    $recordActions = $table->getFlatRecordActions();
    /** @var array<string, mixed> $pages */
    $pages = $resource::getPages();

    expect(array_keys($recordActions))->toBe(['view']);
    expect($table->getFlatBulkActions())->toBe([]);
    expect($table->getHeaderActions())->toBe([]);
    expect($table->getToolbarActions())->toBe([]);
    expect(array_keys($pages))->toBe(['index']);
    expect((bool) $resource::canCreate())->toBeFalse();
    expect((bool) $resource::canEdit($entry))->toBeFalse();
    expect((bool) $resource::canDelete($entry))->toBeFalse();
    expect((bool) $resource::canView($entry))->toBeTrue();
})->with(auditViewerPanels());

it('shows the real impersonator in front of the impersonated actor', function (string $panel, string $page, Role $role): void {
    $viewer = auditViewerSignIn($panel, $role);
    $target = User::factory()->tabulator()->create();
    AuditEntries::create(['actor_id' => $target->id, 'impersonator_id' => $viewer->id]);

    Livewire::test($page)->assertSeeText('user #'.$viewer->id.' as user #'.$target->id);
})->with(auditViewerPanels());
