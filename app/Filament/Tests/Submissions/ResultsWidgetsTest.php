<?php

declare(strict_types=1);

use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Filament\Admin\Widgets\SubmissionsOverTimeChart;
use App\Filament\Organizer\Widgets\ResultsByStateChart;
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
        Filament::setCurrentPanel('admin');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->admin()->createOne());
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
        Filament::setCurrentPanel('organizer');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->organizer()->createOne());
    });

    it('counts only the newest approved or locked version of each event and round', function (): void {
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

        expect(widgetChartLabels($widget->instance()))->toBe(['Approved', 'Locked'])
            ->and(widgetChartSeries($widget->instance()))->toBe([1, 1]);
    });

    it('links to the result monitor', function (): void {
        $event = SubmissionsWorld::event(entries: 2);
        ResultVersionFactory::new()->forEvent($event->eventId)->createOne();

        Livewire::test(ResultsByStateChart::class)
            ->assertSee('Open the result monitor')
            ->assertSeeHtml('href="'.route('filament.organizer.resources.result-monitor.index').'"');
    });

    it('shows an empty state without results', function (): void {
        SubmissionsWorld::event(entries: 2);

        $widget = Livewire::test(ResultsByStateChart::class)
            ->assertOk()
            ->assertSee('No approved results yet')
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

describe('SSG dashboard', function (): void {
    it('carries no count of submitted, under review or rejected results', function (): void {
        Filament::setCurrentPanel('organizer');
        SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
        actingAs(UserFactory::new()->organizer()->createOne());
        $event = SubmissionsWorld::event(entries: 2);
        ResultVersionFactory::new()->forEvent($event->eventId)->submitted()->createOne();

        expect(Filament::getPanel('organizer')->getWidgets())->not->toContain('App\Filament\Organizer\Widgets\AwaitingResultsWidget');

        Livewire::test(ResultsByStateChart::class)->assertDontSee('Submitted')->assertDontSee('Under review')->assertSee('No approved results yet');
    });
});
