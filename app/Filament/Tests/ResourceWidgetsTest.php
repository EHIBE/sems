<?php

declare(strict_types=1);

use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Admin\Resources\AuditLogs\Widgets\AuditTodayWidget;
use App\Filament\Organizer\Resources\Awards\Widgets\AwardWinnersWidget;
use App\Filament\Organizer\Resources\DeductionReports\Widgets\DeductionReportStatusWidget as OrganizerDeductionReportStatusWidget;
use App\Filament\Organizer\Resources\JudgingSetups\Widgets\JudgingSetupReadinessWidget;
use App\Filament\Organizer\Resources\Rounds\Widgets\RoundScheduleWidget;
use App\Filament\Tabulator\Resources\DeductionReports\Widgets\DeductionReportStatusWidget as TabulatorDeductionReportStatusWidget;
use App\Filament\Tabulator\Resources\Volunteers\Widgets\VolunteerDutyWidget;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\AwardFactory;
use Database\Factories\DeductionReportFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\JudgingSetupFactory;
use Database\Factories\RoundFactory;
use Database\Factories\UserFactory;
use Database\Factories\VolunteerAssignmentFactory;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    FrozenClock::at('2026-12-14 01:30:00');
});

function widgetEdition(): int
{
    return EditionFactory::new()->active()->real()->createOne()->id;
}

function utc(string $moment): CarbonImmutable
{
    return CarbonImmutable::parse($moment, 'UTC');
}

it('counts the rounds of today, the running ones and those without an end time', function (): void {
    Filament::setCurrentPanel('organizer');
    $eventId = EventFactory::new()->forEdition(widgetEdition())->createOne()->id;
    RoundFactory::new()->forEvent($eventId)->scheduled(utc('2026-12-14 01:00:00'), utc('2026-12-14 02:00:00'))->createOne();
    RoundFactory::new()->forEvent($eventId)->inSequence(2)->scheduled(utc('2026-12-14 03:00:00'))->createOne();
    RoundFactory::new()->forEvent($eventId)->inSequence(3)->scheduled(utc('2026-12-15 03:00:00'), utc('2026-12-15 04:00:00'))->createOne();
    actingAs(Users::with(Role::Organizer));

    Livewire::test(RoundScheduleWidget::class)
        ->assertSeeInOrder(['Scheduled today', 'Rounds that start today', '2', 'Running now', '1', 'Missing an end time', '1']);
});

it('counts the deduction reports by status for each panel', function (): void {
    $editionId = widgetEdition();
    $eventId = EventFactory::new()->forEdition($editionId)->createOne()->id;

    foreach ([DeductionReportStatus::Pending, DeductionReportStatus::Pending, DeductionReportStatus::Approved, DeductionReportStatus::Withdrawn] as $status) {
        DeductionReportFactory::new()->state(['edition_id' => $editionId, 'event_id' => $eventId])->status($status)->createOne();
    }

    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));
    Livewire::test(OrganizerDeductionReportStatusWidget::class)
        ->assertSeeInOrder(['Pending review', '2', 'Approved', '1', 'Rejected', '0', 'Withdrawn', '1']);

    Filament::setCurrentPanel('tabulator');
    actingAs(Users::with(Role::Tabulator));
    Livewire::test(TabulatorDeductionReportStatusWidget::class)
        ->assertSeeInOrder(['Pending review', 'The deliberation cannot be finalized while one is pending', '2', 'Approved', '1'])
        ->assertDontSee('Withdrawn');
});

it('flags judging setups that judges cannot use yet', function (): void {
    Filament::setCurrentPanel('organizer');
    $eventId = EventFactory::new()->forEdition(widgetEdition())->judged()->createOne()->id;
    JudgingSetupFactory::new()->forEvent($eventId)->withMethod(JudgeMethod::Unset)->createOne();
    actingAs(Users::with(Role::Organizer));

    Livewire::test(JudgingSetupReadinessWidget::class)
        ->assertSeeInOrder(['Setup incomplete', '1', 'Method not set', '1', 'No judges assigned', '1', 'Ready', 'Of 1 judged events', '0']);
});

it('counts the awards waiting for a winner apart from the archived ones', function (): void {
    Filament::setCurrentPanel('organizer');
    $editionId = widgetEdition();
    AwardFactory::new()->state(['edition_id' => $editionId])->createOne();
    AwardFactory::new()->state(['edition_id' => $editionId, 'archived_at' => utc('2026-12-13 00:00:00')])->titled('Best Speaker')->createOne();
    actingAs(Users::with(Role::Organizer));

    Livewire::test(AwardWinnersWidget::class)
        ->assertSeeInOrder(['No winner yet', 'Of 1 active awards', '1', 'Assigned', '0', 'Archived', '1']);
});

it('counts the active volunteers on duty today in a fixed number of queries', function (): void {
    Filament::setCurrentPanel('tabulator');
    $eventId = EventFactory::new()->forEdition(widgetEdition())->createOne()->id;
    EventSessionFactory::new()->forEvent($eventId)->startingAt(utc('2026-12-14 02:00:00'))->createOne();
    $onDuty = UserFactory::new()->volunteer()->createOne();
    UserFactory::new()->volunteer()->createOne();
    $inactive = UserFactory::new()->volunteer()->inactive()->createOne();
    VolunteerAssignmentFactory::new()->forEvent($eventId)->forVolunteer($onDuty->id)->createOne();
    VolunteerAssignmentFactory::new()->forEvent($eventId)->forVolunteer($inactive->id)->createOne();
    actingAs(Users::with(Role::Tabulator));

    DB::enableQueryLog();
    $widget = Livewire::test(VolunteerDutyWidget::class);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    $widget->assertSeeInOrder(['On duty today', 'Of 2 active volunteers', '1', 'Not assigned today', '1']);
    expect($queries)->toBeLessThanOrEqual(12);
});

it('counts the refused attempts of today for the admin', function (): void {
    Filament::setCurrentPanel('admin');
    resolve(AuditRecorder::class)->execute(new AuditEntryData(action: AuditAction::AuthDenied, actor: ActorData::system(), reason: 'publicranking.curtain'));
    actingAs(Users::with(Role::Admin));

    Livewire::test(AuditTodayWidget::class)
        ->assertSeeInOrder(['Denied attempts', 'Someone tried an action their role does not allow', '1']);
});

it('hides each widget from a role without its resource', function (string $panel, string $widget, Role $allowed): void {
    Filament::setCurrentPanel($panel);
    actingAs(Users::with($allowed));
    $canView = $widget::canView() === true;
    actingAs(Users::with(Role::Volunteer));

    expect($canView)->toBeTrue()
        ->and($widget::canView() === true)->toBeFalse();
})->with([
    'rounds' => ['organizer', RoundScheduleWidget::class, Role::Organizer],
    'organizer reports' => ['organizer', OrganizerDeductionReportStatusWidget::class, Role::Organizer],
    'tabulator reports' => ['tabulator', TabulatorDeductionReportStatusWidget::class, Role::Tabulator],
    'judging' => ['organizer', JudgingSetupReadinessWidget::class, Role::Organizer],
    'awards' => ['organizer', AwardWinnersWidget::class, Role::Organizer],
    'volunteers' => ['tabulator', VolunteerDutyWidget::class, Role::Tabulator],
    'audit' => ['admin', AuditTodayWidget::class, Role::Admin],
]);
