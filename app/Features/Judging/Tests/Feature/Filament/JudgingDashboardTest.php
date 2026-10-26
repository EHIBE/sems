<?php

declare(strict_types=1);

use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Enums\RoundStatus;
use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Features\Judging\Filament\Coa\Pages\UnlockRequestsPage as CoaUnlockRequestsPage;
use App\Features\Judging\Filament\Coa\Widgets\JudgedEventsAwaitingLockWidget;
use App\Features\Judging\Filament\Ssg\Pages\UnlockRequestsPage as SsgUnlockRequestsPage;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingPageUsers;
use App\Features\Judging\Tests\Support\JudgingWorld;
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
    Filament::setCurrentPanel('coa');
    judgingAwaitingTabulation(eventName: 'Dance Sport');
    actingAs(JudgingPageUsers::with('coa_member'));

    Livewire::test(JudgedEventsAwaitingLockWidget::class)
        ->assertOk()
        ->assertSee('Judged rounds awaiting tabulation')
        ->assertSee('Dance Sport')
        ->assertSee('3 of 3')
        ->assertDontSee('HYS-J01')
        ->assertDontSee('(Rehearsal)');
});

it('leaves out rounds that are tabulated or still being judged', function (): void {
    Filament::setCurrentPanel('coa');
    $done = JudgingWorld::scene(handlePrefix: 'DON', eventName: 'Tabulated Event');
    JudgingFlow::everyoneLocks($done, $done->roundId(), [9000, 8000, 7000]);
    $partial = JudgingWorld::scene(handlePrefix: 'PAR', eventName: 'Partial Event');
    JudgingFlow::scoreAndLock($partial, $partial->seat(0), $partial->roundId(), [9000, 8000, 7000]);
    actingAs(JudgingPageUsers::with('coa_member'));

    Livewire::test(JudgedEventsAwaitingLockWidget::class)
        ->assertDontSee('Tabulated Event')
        ->assertDontSee('Partial Event')
        ->assertSee('No judged round is waiting');
});

it('shows an empty state when there is no judged event', function (): void {
    Filament::setCurrentPanel('coa');
    actingAs(JudgingPageUsers::with('coa_member'));

    Livewire::test(JudgedEventsAwaitingLockWidget::class)->assertOk()->assertSee('No judged round is waiting');
});

it('leaves the rehearsal marker to the panel band on a rehearsal edition', function (): void {
    Filament::setCurrentPanel('coa');
    judgingAwaitingTabulation(editionId: EditionFactory::new()->rehearsal()->active()->createOne()->id);
    actingAs(JudgingPageUsers::with('coa_member'));

    Livewire::test(JudgedEventsAwaitingLockWidget::class)->assertDontSee('(Rehearsal)')->assertDontSee('Rehearsal edition.');
});

it('turns every role but COA away from the widget', function (): void {
    Filament::setCurrentPanel('coa');
    judgingAwaitingTabulation();

    foreach (['jpg_admin', 'ssg_officer', 'tvp_staff', 'volunteer'] as $role) {
        actingAs(JudgingPageUsers::with($role));

        expect(JudgedEventsAwaitingLockWidget::canView())->toBeFalse();
        Livewire::test(JudgedEventsAwaitingLockWidget::class)->assertForbidden();
    }

    actingAs(JudgingPageUsers::with('coa_member'));

    expect(JudgedEventsAwaitingLockWidget::canView())->toBeTrue();
});

it('puts the widget on the COA dashboard', function (): void {
    judgingAwaitingTabulation(eventName: 'Dance Sport');
    actingAs(JudgingPageUsers::with('coa_member'));

    get(route('filament.coa.pages.panel-dashboard'))->assertOk()->assertSee('Judged rounds awaiting tabulation')->assertSee('Dance Sport');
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
    $coa = JudgingPageUsers::with('coa_member');
    $answered->forceFill(['status' => UnlockRequestStatus::Declined, 'answered_by' => $coa->toActorData()->id, 'answered_at' => CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'), 'answer_reason' => 'The scores stand.'])->save();
}

it('shows the number of pending unlock requests as a navigation badge to COA', function (): void {
    Filament::setCurrentPanel('coa');
    judgingPendingUnlockRequests();
    actingAs(JudgingPageUsers::with('coa_member'));

    expect(CoaUnlockRequestsPage::getNavigationBadge())->toBe('2');
    expect(CoaUnlockRequestsPage::getNavigationBadgeColor())->toBe('warning');
});

it('shows the number of pending unlock requests as a navigation badge to SSG', function (): void {
    Filament::setCurrentPanel('ssg');
    judgingPendingUnlockRequests();
    actingAs(JudgingPageUsers::with('ssg_officer'));

    expect(SsgUnlockRequestsPage::getNavigationBadge())->toBe('2');
    expect(SsgUnlockRequestsPage::getNavigationBadgeColor())->toBe('warning');
});
it('shows no unlock request badge when nothing is pending or the role may not see the inbox', function (): void {
    Filament::setCurrentPanel('coa');
    $scene = JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('coa_member'));

    expect(CoaUnlockRequestsPage::getNavigationBadge())->toBeNull();

    UnlockRequestFactory::new()->forAssignment($scene->seat()->assignmentId)->forRound($scene->roundId())->createOne();
    actingAs(JudgingPageUsers::with('volunteer'));

    expect(CoaUnlockRequestsPage::getNavigationBadge())->toBeNull();
});
