<?php

declare(strict_types=1);

use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Enums\RoundStatus;
use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingPageUsers;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Filament\Organizer\Pages\UnlockRequestsPage as OrganizerUnlockRequestsPage;
use App\Filament\Tabulator\Pages\UnlockRequestsPage as TabulatorUnlockRequestsPage;
use App\Filament\Tabulator\Widgets\JudgedEventsAwaitingLockWidget;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\UnlockRequestFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

function judgingAwaitingTabulation(string $handlePrefix = 'HYS', ?int $editionId = null, ?string $eventName = null): void
{
    $scene = JudgingWorld::scene(method: JudgeMethod::Unset, editionId: $editionId, handlePrefix: $handlePrefix, eventName: $eventName);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    JudgingSetup::query()->where('event_id', $scene->eventId)->update(['method' => JudgeMethod::Average->value]);
}

it('lists the rounds whose judges all locked and that are not tabulated, with counts only', function (): void {
    Filament::setCurrentPanel('tabulator');
    judgingAwaitingTabulation(eventName: 'Dance Sport');
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(JudgedEventsAwaitingLockWidget::class)
        ->assertOk()
        ->assertSee('Judged rounds awaiting tabulation')
        ->assertSee('Dance Sport')
        ->assertSee('3 of 3')
        ->assertDontSee('HYS-J01')
        ->assertDontSee('(Rehearsal)');
});

it('leaves out rounds that are tabulated or still being judged', function (): void {
    Filament::setCurrentPanel('tabulator');
    $done = JudgingWorld::scene(handlePrefix: 'DON', eventName: 'Tabulated Event');
    JudgingFlow::everyoneLocks($done, $done->roundId(), [9000, 8000, 7000]);
    $partial = JudgingWorld::scene(handlePrefix: 'PAR', eventName: 'Partial Event');
    JudgingFlow::scoreAndLock($partial, $partial->seat(0), $partial->roundId(), [9000, 8000, 7000]);
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(JudgedEventsAwaitingLockWidget::class)
        ->assertDontSee('Tabulated Event')
        ->assertDontSee('Partial Event')
        ->assertSee('No judged round is waiting');
});

it('shows an empty state when there is no judged event', function (): void {
    Filament::setCurrentPanel('tabulator');
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(JudgedEventsAwaitingLockWidget::class)->assertOk()->assertSee('No judged round is waiting');
});

it('leaves the rehearsal marker to the panel band on a rehearsal edition', function (): void {
    Filament::setCurrentPanel('tabulator');
    judgingAwaitingTabulation(editionId: EditionFactory::new()->rehearsal()->active()->createOne()->id);
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(JudgedEventsAwaitingLockWidget::class)->assertDontSee('(Rehearsal)')->assertDontSee('Rehearsal edition.');
});

it('turns every role but COA away from the widget', function (): void {
    Filament::setCurrentPanel('tabulator');
    judgingAwaitingTabulation();

    foreach (['admin', 'organizer', 'publication', 'volunteer'] as $role) {
        actingAs(JudgingPageUsers::with($role));

        expect(JudgedEventsAwaitingLockWidget::canView())->toBeFalse();
        Livewire::test(JudgedEventsAwaitingLockWidget::class)->assertForbidden();
    }

    actingAs(JudgingPageUsers::with('tabulator'));

    expect(JudgedEventsAwaitingLockWidget::canView())->toBeTrue();
});

it('puts the widget on the COA dashboard', function (): void {
    judgingAwaitingTabulation(eventName: 'Dance Sport');
    actingAs(JudgingPageUsers::with('tabulator'));

    get(route('filament.tabulator.pages.panel-dashboard'))->assertOk()->assertSee('Judged rounds awaiting tabulation')->assertSee('Dance Sport');
});

it('derives the round status from the real state', function (): void {
    $row = static fn (bool $configured, int $active, int $locked, bool $scores, bool $tabulated, JudgeMethod $method = JudgeMethod::Average): RoundProgressRow => new RoundProgressRow(1, 'Event', 1, 'Round', 1, 1, $method, $configured, $active, $locked, $scores, $tabulated);

    expect($row(false, 3, 0, false, false)->status())->toBe(RoundStatus::SetupIncomplete);
    expect($row(true, 0, 0, false, false)->status())->toBe(RoundStatus::NoJudges);
    expect($row(true, 3, 0, false, false)->status())->toBe(RoundStatus::NotStarted);
    expect($row(true, 3, 1, true, false)->status())->toBe(RoundStatus::InProgress);
    expect($row(true, 3, 3, true, false)->status())->toBe(RoundStatus::AllLockedNotTabulated);
    expect($row(true, 3, 3, true, false, JudgeMethod::Unset)->status())->toBe(RoundStatus::AllLockedWaitingForMethod);
    expect($row(true, 3, 3, true, true)->status())->toBe(RoundStatus::Tabulated);
    expect($row(true, 3, 3, true, true)->statusText())->toBe('Tabulated');
});

it('gives every round status and unlock request status a colour and an icon', function (): void {
    $colors = ['gray', 'info', 'success', 'warning', 'danger', 'primary'];

    foreach (RoundStatus::cases() as $status) {
        expect(in_array($status->getColor(), $colors, true))->toBeTrue();
        expect($status->getLabel() !== '')->toBeTrue();
    }

    foreach (UnlockRequestStatus::cases() as $status) {
        expect(in_array($status->getColor(), $colors, true))->toBeTrue();
    }

    foreach (JudgeMethod::cases() as $method) {
        expect(in_array($method->getColor(), $colors, true))->toBeTrue();
    }

    expect(UnlockRequestStatus::Pending->getColor())->not->toBe(UnlockRequestStatus::Approved->getColor());
});

function judgingPendingUnlockRequests(): void
{
    $scene = JudgingWorld::scene();
    UnlockRequestFactory::new()->forAssignment($scene->seat()->assignmentId)->forRound($scene->roundId())->createOne();
    UnlockRequestFactory::new()->forAssignment($scene->seat(1)->assignmentId)->forRound($scene->roundId())->createOne();
    $answered = UnlockRequestFactory::new()->forAssignment($scene->seat(2)->assignmentId)->forRound($scene->roundId())->createOne();
    $tabulator = JudgingPageUsers::with('tabulator');
    $answered->forceFill(['status' => UnlockRequestStatus::Declined, 'answered_by' => $tabulator->toActorData()->id, 'answered_at' => CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'), 'answer_reason' => 'The scores stand.'])->save();
}

it('shows the number of pending unlock requests as a navigation badge to COA', function (): void {
    Filament::setCurrentPanel('tabulator');
    judgingPendingUnlockRequests();
    actingAs(JudgingPageUsers::with('tabulator'));

    expect(TabulatorUnlockRequestsPage::getNavigationBadge())->toBe('2');
    expect(TabulatorUnlockRequestsPage::getNavigationBadgeColor())->toBe('warning');
});

it('shows the number of pending unlock requests as a navigation badge to SSG', function (): void {
    Filament::setCurrentPanel('organizer');
    judgingPendingUnlockRequests();
    actingAs(JudgingPageUsers::with('organizer'));

    expect(OrganizerUnlockRequestsPage::getNavigationBadge())->toBe('2');
    expect(OrganizerUnlockRequestsPage::getNavigationBadgeColor())->toBe('warning');
});
it('shows no unlock request badge when nothing is pending or the role may not see the inbox', function (): void {
    Filament::setCurrentPanel('tabulator');
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('tabulator'));

    expect(TabulatorUnlockRequestsPage::getNavigationBadge())->toBeNull();

    UnlockRequestFactory::new()->forAssignment($scene->seat()->assignmentId)->forRound($scene->roundId())->createOne();
    actingAs(JudgingPageUsers::with('volunteer'));

    expect(TabulatorUnlockRequestsPage::getNavigationBadge())->toBeNull();
});
