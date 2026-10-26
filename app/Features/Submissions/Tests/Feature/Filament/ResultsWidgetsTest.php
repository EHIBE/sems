<?php

declare(strict_types=1);

use App\Features\Submissions\Filament\Jpg\Widgets\SubmissionsOverTimeChart;
use App\Features\Submissions\Filament\Ssg\Widgets\AwaitingResultsWidget;
use App\Features\Submissions\Filament\Ssg\Widgets\ResultsByStateChart;
use App\Features\Submissions\Filament\Tvp\Widgets\RecentResultsWidget;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Livewire\Component;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

/**
 * @return array<mixed>
 */
function widgetChartData(Component $widget): array
{
    $data = new ReflectionMethod($widget, 'getData')->invoke($widget);

    return is_array($data) ? $data : [];
}

/**
 * @return array<mixed>
 */
function widgetChartSeries(Component $widget): array
{
    $data = widgetChartData($widget);
    $datasets = $data['datasets'] ?? [];

    return is_array($datasets) && isset($datasets[0]) && is_array($datasets[0]) && is_array($datasets[0]['data'] ?? null) ? $datasets[0]['data'] : [];
}

/**
 * @return array<mixed>
 */
function widgetChartLabels(Component $widget): array
{
    $labels = widgetChartData($widget)['labels'] ?? [];

    return is_array($labels) ? $labels : [];
}

describe('submissions over time', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('jpg');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->jpgAdmin()->createOne());
    });

    it('counts the versions submitted per day of the last 14 days in the display timezone', function (): void {
        $event = SubmissionsWorld::event(entries: 2);
        $other = SubmissionsWorld::event(entries: 2);
        $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);

        ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->submittedAt(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'))->createOne();
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->submittedAt(CarbonImmutable::parse('2026-12-13 17:00:00', 'UTC'))->createOne();
        ResultVersionFactory::new()->forEvent($other->eventId)->numbered(1)->submittedAt(CarbonImmutable::parse('2026-12-13 15:00:00', 'UTC'))->createOne();
        ResultVersionFactory::new()->forEvent($other->eventId)->numbered(2)->submittedAt(CarbonImmutable::parse('2026-11-20 05:00:00', 'UTC'))->createOne();
        ResultVersionFactory::new()->forEvent($rehearsal->eventId)->submittedAt(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'))->createOne();

        $widget = Livewire::test(SubmissionsOverTimeChart::class)->assertOk();
        $series = widgetChartSeries($widget->instance());
        $labels = widgetChartLabels($widget->instance());

        expect($series)->toHaveCount(14)
            ->and($labels)->toHaveCount(14)
            ->and($labels[13])->toBe('Mon 14 Dec')
            ->and($labels[0])->toBe('Tue 1 Dec')
            ->and($series[13])->toBe(2)
            ->and($series[12])->toBe(1)
            ->and(array_sum($series))->toBe(3);
    });

    it('shows an empty state when nothing was submitted', function (): void {
        SubmissionsWorld::event(entries: 2);

        $widget = Livewire::test(SubmissionsOverTimeChart::class)
            ->assertOk()
            ->assertSee('No results submitted in the last 14 days')
            ->assertDontSeeHtml('min-height: 280px');

        expect(widgetChartData($widget->instance()))->toBe([]);
    });

    it('shows the data of a rehearsal edition without a heading suffix', function (): void {
        $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);
        ResultVersionFactory::new()->forEvent($rehearsal->eventId)->submittedAt(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'))->createOne();

        $widget = Livewire::test(SubmissionsOverTimeChart::class)
            ->assertSee('Results submitted per day')->assertDontSee('(Rehearsal)')
            ->assertDontSee('Rehearsal edition.');

        expect(array_sum(widgetChartSeries($widget->instance())))->toBe(1);
    });

    it('does not poll and spans two columns', function (): void {
        expect(SubmissionsOverTimeChart::getSort())->toBe(30);

        Livewire::test(SubmissionsOverTimeChart::class)->assertDontSeeHtml('wire:poll');
    });

    it('is visible to staff and forbidden to a volunteer', function (): void {
        expect(SubmissionsOverTimeChart::canView())->toBeTrue();

        actingAs(UserFactory::new()->volunteer()->createOne());

        expect(SubmissionsOverTimeChart::canView())->toBeFalse();
        Livewire::test(SubmissionsOverTimeChart::class)->assertForbidden();
    });
});

describe('results by state', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('ssg');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->ssgOfficer()->createOne());
    });

    it('counts the latest version of each event and round by state', function (): void {
        $first = SubmissionsWorld::event(entries: 2);
        $roundId = SubmissionsWorld::round($first->eventId);
        $second = SubmissionsWorld::event(entries: 2);
        $third = SubmissionsWorld::event(entries: 2);
        $fourth = SubmissionsWorld::event(entries: 2);
        $fifth = SubmissionsWorld::event(entries: 2);
        $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);

        ResultVersionFactory::new()->forEvent($first->eventId)->numbered(1)->superseded()->createOne();
        ResultVersionFactory::new()->forEvent($first->eventId)->numbered(2)->underReview()->createOne();
        ResultVersionFactory::new()->forEvent($first->eventId)->forRound($roundId)->numbered(1)->submitted()->createOne();
        ResultVersionFactory::new()->forEvent($second->eventId)->submitted()->createOne();
        ResultVersionFactory::new()->forEvent($third->eventId)->approved()->createOne();
        ResultVersionFactory::new()->forEvent($fourth->eventId)->locked()->createOne();
        ResultVersionFactory::new()->forEvent($fifth->eventId)->rejected()->createOne();
        ResultVersionFactory::new()->forEvent($rehearsal->eventId)->approved()->createOne();

        $widget = Livewire::test(ResultsByStateChart::class)->assertOk();

        expect(widgetChartLabels($widget->instance()))->toBe(['Submitted', 'Under review', 'Approved', 'Locked', 'Rejected', 'Reopened'])
            ->and(widgetChartSeries($widget->instance()))->toBe([2, 1, 1, 1, 1, 0]);
    });

    it('links to the result monitor', function (): void {
        $event = SubmissionsWorld::event(entries: 2);
        ResultVersionFactory::new()->forEvent($event->eventId)->createOne();

        Livewire::test(ResultsByStateChart::class)
            ->assertSee('Open the result monitor')
            ->assertSeeHtml('href="'.route('filament.ssg.resources.result-monitor.index').'"');
    });

    it('shows an empty state without results', function (): void {
        SubmissionsWorld::event(entries: 2);

        $widget = Livewire::test(ResultsByStateChart::class)
            ->assertOk()
            ->assertSee('No results submitted yet')
            ->assertDontSeeHtml('min-height: 280px');

        expect(widgetChartData($widget->instance()))->toBe([]);
    });

    it('shows the data of a rehearsal edition without a heading suffix', function (): void {
        $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);
        ResultVersionFactory::new()->forEvent($rehearsal->eventId)->approved()->createOne();

        $widget = Livewire::test(ResultsByStateChart::class)->assertSee('Results by state')->assertDontSee('(Rehearsal)');

        expect(array_sum(widgetChartSeries($widget->instance())))->toBe(1);
    });

    it('does not poll and is forbidden to a volunteer', function (): void {
        expect(ResultsByStateChart::getSort())->toBe(40);

        Livewire::test(ResultsByStateChart::class)->assertDontSeeHtml('wire:poll');

        actingAs(UserFactory::new()->volunteer()->createOne());

        Livewire::test(ResultsByStateChart::class)->assertForbidden();
    });
});

describe('awaiting results', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('ssg');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->ssgOfficer()->createOne());
    });

    it('counts the latest results waiting for COA and the ones sent back, highlighted while work waits', function (): void {
        $first = SubmissionsWorld::event(entries: 2);
        $second = SubmissionsWorld::event(entries: 2);
        $third = SubmissionsWorld::event(entries: 2);
        $fourth = SubmissionsWorld::event(entries: 2);
        $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);

        ResultVersionFactory::new()->forEvent($first->eventId)->numbered(1)->superseded()->createOne();
        ResultVersionFactory::new()->forEvent($first->eventId)->numbered(2)->submitted()->createOne();
        ResultVersionFactory::new()->forEvent($second->eventId)->underReview()->createOne();
        ResultVersionFactory::new()->forEvent($third->eventId)->rejected()->createOne();
        ResultVersionFactory::new()->forEvent($fourth->eventId)->approved()->createOne();
        ResultVersionFactory::new()->forEvent($rehearsal->eventId)->submitted()->createOne();

        Livewire::test(AwaitingResultsWidget::class)
            ->assertOk()
            ->assertSee('Awaiting results')
            ->assertDontSee('(Rehearsal)')
            ->assertSeeInOrder(['Waiting for COA', '1 submitted, 1 under review', '2', 'Sent back', '1'])
            ->assertSeeHtml('data-awaiting="waiting"')
            ->assertSeeHtml('href="'.route('filament.ssg.resources.result-monitor.index').'"');
    });

    it('says that nothing waits when every result is settled', function (): void {
        SubmissionsWorld::event(entries: 2);

        Livewire::test(AwaitingResultsWidget::class)
            ->assertSee('Nothing is waiting for COA')
            ->assertSee('No result is waiting for a new version')
            ->assertSeeHtml('data-awaiting="clear"');
    });

    it('shows a rehearsal edition without a heading suffix', function (): void {
        $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);
        ResultVersionFactory::new()->forEvent($rehearsal->eventId)->submitted()->createOne();

        Livewire::test(AwaitingResultsWidget::class)
            ->assertSee('Awaiting results')->assertDontSee('(Rehearsal)')
            ->assertDontSee('Rehearsal edition.');
    });

    it('leads the SSG dashboard, refreshes every thirty seconds and is forbidden to a volunteer', function (): void {
        expect(AwaitingResultsWidget::getSort())->toBe(5)
            ->and(Filament::getPanel('ssg')->getWidgets())->toContain(AwaitingResultsWidget::class)
            ->and(Filament::getPanel('tvp')->getWidgets())->not->toContain(AwaitingResultsWidget::class);

        Livewire::test(AwaitingResultsWidget::class)->assertSeeHtml('wire:poll.30s');

        actingAs(UserFactory::new()->volunteer()->createOne());

        expect(AwaitingResultsWidget::canView())->toBeFalse();
        Livewire::test(AwaitingResultsWidget::class)->assertForbidden();
    });
});

describe('recent results', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('tvp');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->tvpStaff()->createOne());
    });

    it('lists the eight most recently approved results, newest first', function (): void {
        $versions = [];

        for ($minute = 1; $minute <= 10; $minute++) {
            $event = SubmissionsWorld::event(entries: 2);
            $versions[$minute] = ResultVersionFactory::new()
                ->forEvent($event->eventId)
                ->approved(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC')->addMinutes($minute))
                ->createOne();
        }

        $pending = ResultVersionFactory::new()->forEvent(SubmissionsWorld::event(entries: 2)->eventId)->submitted()->createOne();
        $rehearsal = ResultVersionFactory::new()->forEvent(SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2)->eventId)->approved()->createOne();

        Livewire::test(RecentResultsWidget::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$versions[10], $versions[9], $versions[8], $versions[7], $versions[6], $versions[5], $versions[4], $versions[3]], inOrder: true)
            ->assertCanNotSeeTableRecords([$versions[2], $versions[1], $pending, $rehearsal]);
    });

    it('shows the event, a status badge and the approval time without any volunteer name', function (): void {
        $event = SubmissionsWorld::event(entries: 2);
        $volunteer = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Reyes']);
        $locked = SubmissionsWorld::event(entries: 2);
        $corrected = SubmissionsWorld::event(entries: 2);
        ResultVersionFactory::new()->forEvent($event->eventId)->byUser($volunteer->id)->approved(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'))->createOne();
        ResultVersionFactory::new()->forEvent($locked->eventId)->approved(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'))->locked()->createOne();
        ResultVersionFactory::new()->forEvent($corrected->eventId)->approved(CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC'))->corrected()->createOne();

        Livewire::test(RecentResultsWidget::class)
            ->assertSee('VERIFIED')
            ->assertSee('CORRECTED')
            ->assertSee('Mon 14 Dec, 14:00')
            ->assertSee('Final ranking')
            ->assertDontSee('Vic Reyes')
            ->assertDontSee('SUBMITTED');
    });

    it('links to the live feed', function (): void {
        Livewire::test(RecentResultsWidget::class)
            ->assertSee('Open the live feed')
            ->assertSeeHtml('href="'.route('filament.tvp.resources.result-feed.index').'"');
    });

    it('shows an empty state before anything is approved', function (): void {
        Livewire::test(RecentResultsWidget::class)
            ->assertOk()
            ->assertSee('No approved results yet')
            ->assertSee('Recently approved results');
    });

    it('shows the results of a rehearsal edition without a heading suffix', function (): void {
        $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);
        $version = ResultVersionFactory::new()->forEvent($rehearsal->eventId)->approved()->createOne();

        Livewire::test(RecentResultsWidget::class)
            ->assertSee('Recently approved results')->assertDontSee('(Rehearsal)')
            ->assertCanSeeTableRecords([$version]);
    });

    it('does not poll, is forbidden to a volunteer and sits last', function (): void {
        expect(RecentResultsWidget::getSort())->toBe(50);

        Livewire::test(RecentResultsWidget::class)->assertDontSeeHtml('wire:poll');

        actingAs(UserFactory::new()->volunteer()->createOne());

        expect(RecentResultsWidget::canView())->toBeFalse();
        Livewire::test(RecentResultsWidget::class)->assertForbidden();
    });
});
