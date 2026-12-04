<?php

declare(strict_types=1);

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Editions\Tests\Support\Users;
use App\Filament\Organizer\Resources\AuditLogs\AuditLogResource;
use App\Filament\Organizer\Resources\AuditLogs\Pages\ListAuditLogEntries;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\EditionFactory;
use Filament\Facades\Filament;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
});

function organizerAuditRow(AuditSubject $subject, ?int $editionId, AuditAction $action = AuditAction::EventUpdated, ?ActorData $actor = null): AuditLogEntry
{
    $actor ??= Users::with(Role::Organizer)->toActorData();
    resolve(AuditRecorder::class)->execute(new AuditEntryData(action: $action, actor: $actor, subject: $subject, subjectId: 41, editionId: $editionId));

    return AuditLogEntry::query()->latest('id')->firstOrFail();
}

/**
 * @return array{shown: list<AuditLogEntry>, hidden: list<AuditLogEntry>}
 */
function organizerAuditScene(): array
{
    $current = EditionFactory::new()->real()->active()->createOne()->id;
    $older = EditionFactory::new()->real()->closed()->createOne(['year' => 2025])->id;
    $tabulator = Users::with(Role::Tabulator)->toActorData();

    return [
        'shown' => [
            organizerAuditRow(AuditSubject::Event, $current),
            organizerAuditRow(AuditSubject::Slide, $current),
            organizerAuditRow(AuditSubject::StandingsCurtain, $current),
            organizerAuditRow(AuditSubject::Team, null, AuditAction::DirectoryUpdated),
            organizerAuditRow(AuditSubject::Slide, null, AuditAction::SlideshowUpdated),
        ],
        'hidden' => [
            organizerAuditRow(AuditSubject::Event, $current, actor: $tabulator),
            organizerAuditRow(AuditSubject::Event, $current, actor: ActorData::system()),
            organizerAuditRow(AuditSubject::Event, $current, actor: Users::with(Role::Admin)->toActorData()),
            organizerAuditRow(AuditSubject::Slide, null, AuditAction::SlideshowUpdated, Users::with(Role::Publication)->toActorData()),
            organizerAuditRow(AuditSubject::ResultVersion, $current, AuditAction::ResultApproved, $tabulator),
            organizerAuditRow(AuditSubject::ResultVersion, $current, AuditAction::ResultLocked, $tabulator),
            organizerAuditRow(AuditSubject::Event, $older),
            organizerAuditRow(AuditSubject::Setting, $current),
            organizerAuditRow(AuditSubject::User, $current),
            organizerAuditRow(AuditSubject::Release, $current),
            organizerAuditRow(AuditSubject::Event, null),
            organizerAuditRow(AuditSubject::Team, $older, AuditAction::DirectoryUpdated),
            organizerAuditRow(AuditSubject::Setting, null, AuditAction::SettingsUpdated),
            organizerAuditRow(AuditSubject::ResultVersion, $current, AuditAction::ResultSubmitted),
            organizerAuditRow(AuditSubject::ResultVersion, $current, AuditAction::ResultRejected),
            organizerAuditRow(AuditSubject::ResultVersion, $current, AuditAction::ResultNoteAdded),
            organizerAuditRow(AuditSubject::ResultVersion, $current, AuditAction::SegmentScoresEntered),
            organizerAuditRow(AuditSubject::ResultEntry, $current, AuditAction::EntryDisqualified),
        ],
    ];
}

it('shows the SSG officer the current edition rows and the shared directory and slide rows of the allowed subjects', function (): void {
    $scene = organizerAuditScene();
    actingAs(Users::with(Role::Organizer));

    get('/organizer/audit-log')->assertOk()->assertSee('Audit log');

    Livewire::test(ListAuditLogEntries::class)
        ->assertCanSeeTableRecords($scene['shown'])
        ->assertCanNotSeeTableRecords($scene['hidden'])
        ->assertCountTableRecords(5);
});

it('leaves out the request details, the edition filter and the export', function (): void {
    $scene = organizerAuditScene();
    actingAs(Users::with(Role::Organizer));

    $page = Livewire::test(ListAuditLogEntries::class);
    $page->assertTableColumnDoesNotExist('ip');
    $page->assertTableColumnExists('reason');
    $page->assertActionDoesNotExist('export');

    $livewire = $page->instance();
    assert($livewire instanceof HasTable);
    $subjects = $livewire->getTable()->getFilter('subject_type');
    assert($subjects instanceof SelectFilter);

    expect($livewire->getTable()->getFilter('edition'))->toBeNull()
        ->and(array_keys($subjects->getOptions()))->not->toContain('user', 'setting');

    $page->mountTableAction('view', $scene['shown'][0]);
    $page->assertMountedActionModalSee('Who and what it touched');
    $page->assertMountedActionModalDontSee(['User agent', 'IP address']);
});

it('finds nothing through a forged subject type filter', function (): void {
    $scene = organizerAuditScene();
    actingAs(Users::with(Role::Organizer));

    Livewire::test(ListAuditLogEntries::class)
        ->filterTable('subject_type', AuditSubject::User->value)
        ->assertCanNotSeeTableRecords([...$scene['shown'], ...$scene['hidden']])
        ->assertCountTableRecords(0);
});

it('lets the SSG officer open only an allowed row written by an organizer', function (): void {
    $scene = organizerAuditScene();
    $organizer = Users::with(Role::Organizer);
    $tabulator = Users::with(Role::Tabulator);
    $opens = static fn (AuditLogEntry $entry): bool => AuditLogResource::getViewAuthorizationResponse($entry)->allowed();
    actingAs($organizer);

    expect(array_map($opens, $scene['shown']))->each->toBeTrue()
        ->and(array_map($opens, array_slice($scene['hidden'], 0, 6)))->each->toBeFalse()
        ->and(Gate::forUser($organizer)->allows('viewScoped', [$scene['shown'][0], Role::Tabulator]))->toBeFalse()
        ->and(Gate::forUser($organizer)->allows('view', $scene['shown'][0]))->toBeFalse()
        ->and(Gate::forUser($tabulator)->allows('viewScoped', [$scene['shown'][0], Role::Organizer]))->toBeFalse();
});

it('answers a role from another panel with 403 at the SSG audit log, at the door and on the component', function (Role $role): void {
    organizerAuditScene();
    actingAs(Users::with($role));

    get('/organizer/audit-log')->assertForbidden();
    Livewire::test(ListAuditLogEntries::class)->assertForbidden();
})->with([Role::Admin, Role::Tabulator, Role::Publication, Role::Volunteer]);
