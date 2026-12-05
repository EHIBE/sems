<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Category;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Admin\Pages\BackupPage;
use App\Filament\Admin\Pages\FailedJobsPage;
use App\Filament\Admin\Pages\JudgeResetToolsPage;
use App\Filament\Admin\Pages\NotificationLogPage;
use App\Filament\Admin\Pages\VolunteerPasswordsPage;
use App\Filament\Admin\Resources\AuditLogs\Pages\ListAuditLogEntries as AdminListAuditLogEntries;
use App\Filament\Admin\Resources\PublicationStaff\Pages\ListPublicationStaff;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Organizer\Pages\JudgingProgressPage as OrganizerJudgingProgressPage;
use App\Filament\Organizer\Pages\SessionCalendarPage;
use App\Filament\Organizer\Pages\UnlockRequestsPage as OrganizerUnlockRequestsPage;
use App\Filament\Organizer\Pages\VerificationActivityPage as OrganizerVerificationActivityPage;
use App\Filament\Organizer\Resources\AuditLogs\Pages\ListAuditLogEntries as OrganizerListAuditLogEntries;
use App\Filament\Organizer\Resources\Awards\Pages\ListAwards;
use App\Filament\Organizer\Resources\Categories\Pages\ListCategories;
use App\Filament\Organizer\Resources\DeductionReports\Pages\ListDeductionReports as OrganizerListDeductionReports;
use App\Filament\Organizer\Resources\Editions\Pages\ListEditions;
use App\Filament\Organizer\Resources\Events\Pages\EditEvent;
use App\Filament\Organizer\Resources\Events\Pages\ListEvents as OrganizerListEvents;
use App\Filament\Organizer\Resources\Events\RelationManagers\EntriesRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\PointsTableRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\RoundsRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\SessionsRelationManager;
use App\Filament\Organizer\Resources\JudgingSetups\Pages\EditJudgingSetup;
use App\Filament\Organizer\Resources\JudgingSetups\Pages\ListJudgingSetups;
use App\Filament\Organizer\Resources\JudgingSetups\RelationManagers\JudgesRelationManager;
use App\Filament\Organizer\Resources\ResultMonitor\Pages\ListResultMonitor;
use App\Filament\Organizer\Resources\Rounds\Pages\ListRounds;
use App\Filament\Organizer\Resources\Slides\Pages\ListSlides;
use App\Filament\Organizer\Resources\Teams\Pages\ListTeams;
use App\Filament\Organizer\Resources\Venues\Pages\ListVenues;
use App\Filament\Publication\Pages\CoveragePage;
use App\Filament\Publication\Pages\JudgingProgressPage as PublicationJudgingProgressPage;
use App\Filament\Publication\Pages\VerificationActivityPage as PublicationVerificationActivityPage;
use App\Filament\Publication\Resources\Events\Pages\ListEvents as PublicationListEvents;
use App\Filament\Publication\Resources\PublicationStaff\Pages\ManagePublicationStaff;
use App\Filament\Publication\Resources\ResultFeed\Pages\ListResultFeed;
use App\Filament\Tabulator\Pages\AdditionsPage;
use App\Filament\Tabulator\Pages\ConsolidationPage;
use App\Filament\Tabulator\Pages\EventLifecyclePage;
use App\Filament\Tabulator\Pages\JudgingProgressPage as TabulatorJudgingProgressPage;
use App\Filament\Tabulator\Pages\ReviewQueuePage;
use App\Filament\Tabulator\Pages\UnlockRequestsPage as TabulatorUnlockRequestsPage;
use App\Filament\Tabulator\Resources\AuditLogs\Pages\ListAuditLogEntries as TabulatorListAuditLogEntries;
use App\Filament\Tabulator\Resources\DeductionReports\Pages\ListDeductionReports as TabulatorListDeductionReports;
use App\Filament\Tabulator\Resources\Events\Pages\ListEvents as TabulatorListEvents;
use App\Filament\Tabulator\Resources\Volunteers\Pages\ListVolunteers;
use App\Filament\Tabulator\Resources\Volunteers\Pages\ViewVolunteer;
use App\Filament\Tabulator\Resources\Volunteers\RelationManagers\AssignedRoundsRelationManager;
use App\Shared\Authorization\Role;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Database\Factories\JudgingSetupFactory;
use Database\Factories\UserFactory;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

dataset('tables', fn (): array => [
    'admin users' => ['admin', Role::SuperAdmin, ListUsers::class, null, 6],
    'admin audit log' => ['admin', Role::SuperAdmin, AdminListAuditLogEntries::class, null, 7],
    'admin judge reset tools' => ['admin', Role::SuperAdmin, JudgeResetToolsPage::class, null, 6],
    'admin volunteer passwords' => ['admin', Role::SuperAdmin, VolunteerPasswordsPage::class, null, 6],
    'admin notification log' => ['admin', Role::SuperAdmin, NotificationLogPage::class, null, 6],
    'admin failed jobs' => ['admin', Role::SuperAdmin, FailedJobsPage::class, null, 6],
    'admin backups' => ['admin', Role::SuperAdmin, BackupPage::class, null, 6],
    'organizer awards' => ['organizer', Role::Organizer, ListAwards::class, null, 6],
    'organizer categories' => ['organizer', Role::Organizer, ListCategories::class, null, 6],
    'organizer deduction reports' => ['organizer', Role::Organizer, OrganizerListDeductionReports::class, null, 6],
    'organizer editions' => ['organizer', Role::Organizer, ListEditions::class, null, 6],
    'organizer events' => ['organizer', Role::Organizer, OrganizerListEvents::class, null, 6],
    'organizer judging setups' => ['organizer', Role::Organizer, ListJudgingSetups::class, null, 6],
    'organizer result monitor' => ['organizer', Role::Organizer, ListResultMonitor::class, null, 6],
    'organizer rounds' => ['organizer', Role::Organizer, ListRounds::class, null, 6],
    'organizer slides' => ['organizer', Role::Organizer, ListSlides::class, null, 6],
    'organizer teams' => ['organizer', Role::Organizer, ListTeams::class, null, 6],
    'organizer venues' => ['organizer', Role::Organizer, ListVenues::class, null, 6],
    'organizer schedule' => ['organizer', Role::Organizer, SessionCalendarPage::class, null, 6],
    'organizer judging progress' => ['organizer', Role::Organizer, OrganizerJudgingProgressPage::class, null, 6],
    'organizer unlock requests' => ['organizer', Role::Organizer, OrganizerUnlockRequestsPage::class, null, 6],
    'organizer verification activity' => ['organizer', Role::Organizer, OrganizerVerificationActivityPage::class, null, 6],
    'organizer event rounds' => ['organizer', Role::Organizer, RoundsRelationManager::class, 'event', 6],
    'organizer event sessions' => ['organizer', Role::Organizer, SessionsRelationManager::class, 'event', 6],
    'organizer event entries' => ['organizer', Role::Organizer, EntriesRelationManager::class, 'event', 6],
    'organizer event points table' => ['organizer', Role::Organizer, PointsTableRelationManager::class, 'event', 6],
    'organizer judges' => ['organizer', Role::Organizer, JudgesRelationManager::class, 'judging setup', 6],
    'tabulator events' => ['tabulator', Role::Tabulator, TabulatorListEvents::class, null, 6],
    'tabulator audit log' => ['tabulator', Role::Tabulator, TabulatorListAuditLogEntries::class, null, 7],
    'tabulator deduction reports' => ['tabulator', Role::Tabulator, TabulatorListDeductionReports::class, null, 6],
    'organizer audit log' => ['organizer', Role::Organizer, OrganizerListAuditLogEntries::class, null, 7],
    'tabulator volunteers' => ['tabulator', Role::Tabulator, ListVolunteers::class, null, 6],
    'tabulator additions' => ['tabulator', Role::Tabulator, AdditionsPage::class, null, 8],
    'tabulator consolidation' => ['tabulator', Role::Tabulator, ConsolidationPage::class, null, 6],
    'tabulator event lifecycle' => ['tabulator', Role::Tabulator, EventLifecyclePage::class, null, 6],
    'tabulator review queue' => ['tabulator', Role::Tabulator, ReviewQueuePage::class, null, 6],
    'tabulator judging progress' => ['tabulator', Role::Tabulator, TabulatorJudgingProgressPage::class, null, 6],
    'tabulator unlock requests' => ['tabulator', Role::Tabulator, TabulatorUnlockRequestsPage::class, null, 6],
    'tabulator assigned rounds' => ['tabulator', Role::Tabulator, AssignedRoundsRelationManager::class, 'volunteer', 8],
    'publication events' => ['publication', Role::Publication, PublicationListEvents::class, null, 6],
    'publication result feed' => ['publication', Role::Publication, ListResultFeed::class, null, 6],
    'publication judging progress' => ['publication', Role::Publication, PublicationJudgingProgressPage::class, null, 6],
    'publication verification activity' => ['publication', Role::Publication, PublicationVerificationActivityPage::class, null, 6],
    'publication staff' => ['publication', Role::Publication, ManagePublicationStaff::class, null, 6],
    'publication coverage' => ['publication', Role::Publication, CoveragePage::class, null, 6],
    'admin publication staff' => ['admin', Role::SuperAdmin, ListPublicationStaff::class, null, 6],
]);

/**
 * @return array{ownerRecord?: Model, pageClass?: string}
 */
function tableLayoutParameters(?string $owner, int $editionId): array
{
    return match ($owner) {
        'event' => ['ownerRecord' => EventFactory::new()->forEdition($editionId)->createOne(), 'pageClass' => EditEvent::class, 6],
        'judging setup' => [
            'ownerRecord' => JudgingSetupFactory::new()->forEvent(EventFactory::new()->forEdition($editionId)->createOne()->id)->createOne(),
            'pageClass' => EditJudgingSetup::class,
        ],
        'volunteer' => ['ownerRecord' => UserFactory::new()->volunteer()->createOne(), 'pageClass' => ViewVolunteer::class, 6],
        default => [],
    };
}

it('keeps the default columns within the table ceiling and groups two or more row actions', function (string $panel, Role $role, string $component, ?string $owner, int $maximumColumns): void {
    Filament::setCurrentPanel($panel);
    $editionId = EditionFactory::new()->real()->active()->createOne()->id;
    actingAs(Users::with($role));

    $livewire = Livewire::test($component, tableLayoutParameters($owner, $editionId))->instance();
    assert($livewire instanceof HasTable);
    $table = $livewire->getTable();
    $recordActions = array_values($table->getRecordActions());

    expect(count($table->getVisibleColumns()))->toBeLessThanOrEqual($maximumColumns)
        ->and(count($recordActions))->toBeLessThanOrEqual(1);

    if ($recordActions !== [] && $recordActions[0] instanceof ActionGroup) {
        expect(count($recordActions[0]->getActions()))->toBeGreaterThanOrEqual(2);
    }
})->with('tables');

it('keeps the grouped delete of a category hidden from a read-only role', function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(User::factory()->tabulator()->create());
    $category = Category::factory()->create();

    Livewire::test(ListCategories::class)
        ->assertCanSeeTableRecords([$category])
        ->assertTableActionHidden('delete', $category);
});
