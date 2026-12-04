<?php

declare(strict_types=1);

use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\Pages;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Filament\Organizer\Resources\ResultMonitor\Pages\ListResultMonitor;
use App\Filament\Organizer\Resources\ResultMonitor\ResultMonitorResource;
use Carbon\CarbonImmutable;
use Database\Factories\AttachmentFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
    SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
    actingAs(UserFactory::new()->organizer()->createOne());
});

it('shows only the newest approved or locked version of each scope, never an unapproved one', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundA = SubmissionsWorld::round($event->eventId, sequence: 1);
    $roundB = SubmissionsWorld::round($event->eventId, sequence: 2);
    $roundC = SubmissionsWorld::round($event->eventId, sequence: 3);
    $old = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->createOne();
    $approved = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->createOne();
    $pending = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(3)->underReview()->createOne();
    $submitted = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundA)->numbered(1)->submitted()->createOne();
    $rejected = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundB)->numbered(1)->rejected()->createOne();
    $locked = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundC)->numbered(1)->locked()->createOne();
    $reopened = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundC)->numbered(2)->reopened($locked->id)->createOne();
    $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);
    $elsewhere = ResultVersionFactory::new()->forEvent($rehearsal->eventId)->approved()->createOne();

    Livewire::test(ListResultMonitor::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$approved, $locked])
        ->assertCanNotSeeTableRecords([$old, $pending, $submitted, $rejected, $reopened, $elsewhere]);
});

it('shows nothing unapproved through a forged state filter', function (string $state): void {
    $event = SubmissionsWorld::event(entries: 2);
    $hidden = ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $state])->createOne();

    Livewire::test(ListResultMonitor::class)
        ->set('tableFilters.state.value', $state)
        ->assertCanNotSeeTableRecords([$hidden])
        ->assertCountTableRecords(0);
})->with(['submitted', 'under_review', 'rejected', 'draft', 'reopened']);

it('offers only the approved and locked states in the state filter', function (): void {
    $filter = Pages::monitor(Livewire::test(ListResultMonitor::class))->getTable()->getFilter('state');

    expect($filter instanceof SelectFilter ? $filter->getOptions() : [])->toBe(['approved' => 'Approved', 'locked' => 'Locked']);
});

it('names the event, the scope, the state, who entered it, the photos and the age', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    DB::table('events')->where('id', $event->eventId)->update(['name' => 'Basketball']);
    $roundId = SubmissionsWorld::round($event->eventId);
    DB::table('rounds')->where('id', $roundId)->update(['name' => 'Semi final']);
    $vic = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Reyes']);
    $final = ResultVersionFactory::new()->forEvent($event->eventId)->byUser($vic->id)->approved()->withPhotosExpected(2)->submittedAt(CarbonImmutable::parse('2026-12-14 06:18:00', 'UTC'))->createOne();
    AttachmentFactory::new()->forVersion($final->id)->createOne();
    $system = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->bySystem()->approved()->createOne();

    $component = Livewire::test(ListResultMonitor::class);

    $component->assertTableColumnStateSet('event_name', 'Basketball', $final);
    $component->assertTableColumnStateSet('scope', 'Final ranking', $final);
    $component->assertTableColumnStateSet('scope', 'Semi final', $system);
    $component->assertTableColumnFormattedStateSet('state', 'Approved', $final);
    $component->assertTableColumnStateSet('created_by', 'Vic Reyes', $final);
    $component->assertTableColumnStateSet('created_by', 'System', $system);
    $component->assertTableColumnStateSet('photos', '1 of 2', $final);
    $component->assertTableColumnStateSet('submitted_at', '12 minutes', $final);
});

it('draws the result path beside the state of each result', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($event->eventId)->approved()->createOne();

    Livewire::test(ListResultMonitor::class)
        ->assertSee('Approved')
        ->assertSeeHtml('data-result-path="3"');
});

it('filters by state and by event', function (): void {
    $one = SubmissionsWorld::event(entries: 2);
    $two = SubmissionsWorld::event(entries: 2);
    $locked = ResultVersionFactory::new()->forEvent($one->eventId)->locked()->createOne();
    $approved = ResultVersionFactory::new()->forEvent($two->eventId)->approved()->createOne();

    Livewire::test(ListResultMonitor::class)
        ->filterTable('state', 'approved')
        ->assertCanSeeTableRecords([$approved])
        ->assertCanNotSeeTableRecords([$locked])
        ->removeTableFilter('state')
        ->filterTable('event_id', $one->eventId)
        ->assertCanSeeTableRecords([$locked])
        ->assertCanNotSeeTableRecords([$approved]);
});

it('orders by the last change, newest first', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundA = SubmissionsWorld::round($event->eventId, sequence: 1);
    $roundB = SubmissionsWorld::round($event->eventId, sequence: 2);
    $older = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundA)->approved()->state(['updated_at' => '2026-12-14 05:00:00'])->createOne();
    $newer = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundB)->approved()->state(['updated_at' => '2026-12-14 06:00:00'])->createOne();

    Livewire::test(ListResultMonitor::class)->assertCanSeeTableRecords([$newer, $older], inOrder: true);
});

it('encodes markup in names instead of rendering it', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    DB::table('events')->where('id', $event->eventId)->update(['name' => '<script>alert(1)</script>']);
    $vic = UserFactory::new()->volunteer()->createOne(['name' => '<img src=x onerror=alert(2)>']);
    ResultVersionFactory::new()->forEvent($event->eventId)->byUser($vic->id)->approved()->createOne();

    Livewire::test(ListResultMonitor::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<img src=x onerror=alert(2)>');
});
it('offers no way to create, edit or delete a result', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->createOne();

    expect(ResultMonitorResource::canCreate())->toBeFalse()
        ->and(ResultMonitorResource::canEdit($version))->toBeFalse()
        ->and(ResultMonitorResource::canDelete($version))->toBeFalse()
        ->and(array_keys(ResultMonitorResource::getPages()))->toBe(['index']);

    $component = Livewire::test(ListResultMonitor::class);

    expect(array_keys(Pages::monitor($component)->getTable()->getFlatRecordActions()))->toBe(['exportSheet']);
    expect(Pages::monitor($component)->getTable()->getToolbarActions())->toBe([]);
});

it('stays closed to a volunteer and open to the staff roles', function (): void {
    expect(ResultMonitorResource::canViewAny())->toBeTrue();

    actingAs(UserFactory::new()->volunteer()->createOne());

    expect(ResultMonitorResource::canViewAny())->toBeFalse();

    foreach ([UserFactory::new()->tabulator(), UserFactory::new()->publication(), UserFactory::new()->admin()] as $staff) {
        actingAs($staff->createOne());

        expect(ResultMonitorResource::canViewAny())->toBeTrue();
    }
});

it('clamps a tampered page size to 100', function (): void {
    $event = SubmissionsWorld::event(entries: 1);
    $volunteer = UserFactory::new()->volunteer()->createOne();

    foreach (range(1, 101) as $number) {
        $roundId = SubmissionsWorld::round($event->eventId, sequence: $number);
        ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->byUser($volunteer->id)->withClientUuid(null)->approved()->createOne();
    }

    $component = Livewire::test(ListResultMonitor::class)->set('tableRecordsPerPage', 100000);

    expect(Pages::monitor($component)->getTableRecordsPerPage())->toBe(100);
    expect(Pages::monitor($component)->getTableRecords())->toHaveCount(100);
    expect(ResultVersion::query()->count())->toBe(101);
});

it('looks up names once per page whatever the number of rows', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteers = [UserFactory::new()->volunteer()->createOne()->id, UserFactory::new()->volunteer()->createOne()->id];

    foreach (range(1, 2) as $sequence) {
        ResultVersionFactory::new()->forEvent($event->eventId)->forRound(SubmissionsWorld::round($event->eventId, sequence: $sequence))->byUser($volunteers[0])->approved()->createOne();
    }

    $few = QueryCounter::during(fn () => Livewire::test(ListResultMonitor::class));

    foreach (range(3, 12) as $sequence) {
        ResultVersionFactory::new()->forEvent($event->eventId)->forRound(SubmissionsWorld::round($event->eventId, sequence: $sequence))->byUser($volunteers[$sequence % 2])->approved()->createOne();
    }

    $many = QueryCounter::during(fn () => Livewire::test(ListResultMonitor::class));

    expect($many - $few)->toBeLessThanOrEqual(1);
});

it('names the rounds of many events with the same number of queries as one event', function (): void {
    $addEvent = static function (): void {
        $event = SubmissionsWorld::event(entries: 2);
        ResultVersionFactory::new()->forEvent($event->eventId)->forRound(SubmissionsWorld::round($event->eventId))->approved()->createOne();
    };

    $addEvent();
    app()->forgetScopedInstances();
    $few = QueryCounter::during(fn () => Livewire::test(ListResultMonitor::class)->assertCountTableRecords(1));

    foreach (range(1, 10) as $ignored) {
        $addEvent();
    }

    app()->forgetScopedInstances();
    $many = QueryCounter::during(fn () => Livewire::test(ListResultMonitor::class)->assertCountTableRecords(11));

    expect($many)->toBeLessThanOrEqual($few);
    expect($many)->toBeLessThanOrEqual(7);
});
