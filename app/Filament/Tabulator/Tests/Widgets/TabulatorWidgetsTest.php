<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Filament\Tabulator\Widgets\DecisionsOverTimeChart;
use App\Filament\Tabulator\Widgets\QueueOverviewWidget;
use App\Filament\Tabulator\Widgets\RecentDecisionsWidget;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\DecisionFactory;
use Database\Factories\EditionFactory;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

dataset('tabulator dashboard widgets', [
    'queue overview' => [QueueOverviewWidget::class],
    'recent decisions' => [RecentDecisionsWidget::class],
    'decisions over time' => [DecisionsOverTimeChart::class],
]);

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

it('shows the waiting, under review and oldest figures of the queue', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $first = VerificationWorld::event(name: 'Basketball Men');
    $second = VerificationWorld::event(name: 'Chess Open');
    $third = VerificationWorld::event(name: 'Track Relay');
    VerificationWorld::version($first, submittedAt: CarbonImmutable::parse('2026-12-14 05:20:00', 'UTC'));
    VerificationWorld::version($second, submittedAt: CarbonImmutable::parse('2026-12-14 05:50:00', 'UTC'));
    VerificationWorld::version($third, VersionState::UnderReview, submittedAt: CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'));
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(QueueOverviewWidget::class)
        ->assertOk()
        ->assertSee('Verification queue')
        ->assertSee('Waiting')
        ->assertSee('Under review')
        ->assertSee('Oldest waiting')
        ->assertSee('40 min')
        ->assertSee('Basketball Men')
        ->assertDontSee('(Rehearsal)');
});

it('colours the oldest waiting result by its age against the 30 minute limit', function (int $minutes, string $band): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(name: 'Basketball Men'), submittedAt: CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')->subMinutes($minutes));
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(QueueOverviewWidget::class)
        ->assertSee($minutes.' min')
        ->assertSeeHtml('data-age-band="'.$band.'"');
})->with([
    'under 15 minutes is green' => [14, 'success'],
    'from 15 minutes is amber' => [15, 'warning'],
    'at the 30 minute limit is still amber' => [30, 'warning'],
    'over 30 minutes is red' => [31, 'danger'],
]);

it('refreshes the queue overview every fifteen seconds and leads the dashboard', function (): void {
    VerificationWorld::event();
    actingAs(Users::with(Role::Tabulator));

    expect(QueueOverviewWidget::getSort())->toBe(1)
        ->and(RecentDecisionsWidget::getSort())->toBeLessThan(DecisionsOverTimeChart::getSort());

    Livewire::test(QueueOverviewWidget::class)->assertSeeHtml('wire:poll.15s');
});

it('says that nothing is waiting when the queue is empty', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::event();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(QueueOverviewWidget::class)
        ->assertSee('Nothing is waiting for review')
        ->assertSee('The queue is empty')
        ->assertSee('None');
});

it('leaves the rehearsal marker to the panel band on a rehearsal edition', function (string $widget): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $rehearsal = EditionFactory::new()->rehearsal()->active()->createOne();
    VerificationWorld::event($rehearsal->id);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test($widget)->assertOk()->assertDontSee('(Rehearsal)')->assertDontSee('Rehearsal edition.');
})->with('tabulator dashboard widgets');

it('shows the latest decisions with the decision badge and the time and no names', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event(name: 'Basketball Men');
    $versionId = VerificationWorld::version($event, VersionState::Rejected);
    $tabulator = UserFactory::new()->tabulator()->createOne(['name' => 'Carla Tabulator']);
    $rejected = DecisionFactory::new()->forVersion($versionId)->decidedBy($tabulator->id)->rejected('The sheet does not match the ranks.')->at(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'))->createOne();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(RecentDecisionsWidget::class)
        ->assertOk()
        ->assertSee('Recent decisions')
        ->assertSee('Basketball Men')
        ->assertSee('Rejected')
        ->assertSee('14 Dec 13:00')
        ->assertDontSee('Carla Tabulator')
        ->assertCanSeeTableRecords([(string) $rejected->id]);
});

it('keeps only the eight latest decisions in the table', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $versionId = VerificationWorld::version(VerificationWorld::event());
    $ids = [];

    foreach (range(1, 9) as $minute) {
        $ids[] = (string) DecisionFactory::new()->forVersion($versionId)->note('Note '.$minute)->at(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC')->addMinutes($minute))->createOne()->id;
    }

    actingAs(Users::with(Role::Tabulator));

    Livewire::test(RecentDecisionsWidget::class)
        ->assertCanSeeTableRecords(array_slice($ids, 1))
        ->assertCanNotSeeTableRecords([$ids[0]]);
});

it('shows an empty state when COA has decided nothing', function (): void {
    VerificationWorld::event();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(RecentDecisionsWidget::class)
        ->assertSee('No decisions yet')
        ->assertSee('Decisions appear here as soon as COA opens, approves or rejects a result.')
        ->assertDontSeeHtml('fi-ta-empty-state-icon-bg');
});

it('does not list decisions of an event outside the current edition', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::activeEdition();
    $other = EditionFactory::new()->rehearsal()->active()->createOne();
    $foreign = VerificationWorld::version(VerificationWorld::event($other->id, name: 'Foreign Event'));
    DecisionFactory::new()->forVersion($foreign)->note('Foreign note')->createOne();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(RecentDecisionsWidget::class)->assertDontSee('Foreign Event');
});

it('counts approvals and rejections of the last fourteen days', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $versionId = VerificationWorld::version(VerificationWorld::event(), VersionState::Approved);
    $at = fn (string $moment): CarbonImmutable => CarbonImmutable::parse($moment, 'UTC');

    DecisionFactory::new()->forVersion($versionId)->of(VerificationDecision::Approved, VersionState::UnderReview, VersionState::Approved)->at($at('2026-12-14 04:00:00'))->createOne();
    DecisionFactory::new()->forVersion($versionId)->of(VerificationDecision::CorrectedApproved, VersionState::UnderReview, VersionState::Approved)->at($at('2026-12-13 04:00:00'))->createOne();
    DecisionFactory::new()->forVersion($versionId)->rejected('The sheet does not match the ranks.')->at($at('2026-12-10 04:00:00'))->createOne();
    DecisionFactory::new()->forVersion($versionId)->of(VerificationDecision::Approved, VersionState::UnderReview, VersionState::Approved)->at($at('2026-11-20 04:00:00'))->createOne();
    DecisionFactory::new()->forVersion($versionId)->note('A note is not a decision')->at($at('2026-12-14 03:00:00'))->createOne();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(DecisionsOverTimeChart::class)
        ->assertOk()
        ->assertSee('Approvals and rejections')
        ->assertSee('Approvals: 2. Rejections: 1.');
});

it('shows an empty state in the chart when nothing was decided', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::event();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(DecisionsOverTimeChart::class)
        ->assertSee('No approvals or rejections yet')
        ->assertDontSeeHtml('min-height: 260px');
});

it('turns every role but COA away from the widgets', function (): void {
    VerificationWorld::event();

    foreach ([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer] as $role) {
        actingAs(Users::with($role));

        expect(QueueOverviewWidget::canView())->toBeFalse();
        expect(RecentDecisionsWidget::canView())->toBeFalse();
        expect(DecisionsOverTimeChart::canView())->toBeFalse();
        Livewire::test(QueueOverviewWidget::class)->assertForbidden();
        Livewire::test(RecentDecisionsWidget::class)->assertForbidden();
        Livewire::test(DecisionsOverTimeChart::class)->assertForbidden();
    }

    actingAs(Users::with(Role::Tabulator));

    expect(QueueOverviewWidget::canView())->toBeTrue();
    expect(RecentDecisionsWidget::canView())->toBeTrue();
    expect(DecisionsOverTimeChart::canView())->toBeTrue();
});
it('puts the widgets on the COA dashboard', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(name: 'Basketball Men'));
    actingAs(Users::with(Role::Tabulator));

    get(route('filament.tabulator.pages.panel-dashboard'))
        ->assertOk()
        ->assertSee('Recent decisions')
        ->assertSee('Approvals and rejections')
        ->assertSee('Oldest waiting');
});
