<?php

declare(strict_types=1);

use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Tests\Support\JudgingPageUsers;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Filament\Organizer\Resources\Events\Pages\EditEvent;
use App\Filament\Organizer\Resources\Events\Pages\ViewEvent;
use App\Filament\Organizer\Resources\Events\RelationManagers\EntriesRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\PointsTableRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\RoundsRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\SegmentsRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\SessionsRelationManager;
use App\Shared\Authorization\Role;
use Database\Factories\EventFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
    Support::useEdition(Support::edition());
});

/**
 * @return array{0: Event, 1: Event, 2: Event}
 */
function managedPageantWithTwoSegments(string $firstLabel = 'Talent'): array
{
    $pageant = Event::factory()->pageant()->create(['name' => 'Hiyas']);

    return [
        $pageant,
        Event::factory()->segmentOf($pageant, '40.00')->create(['name' => 'Hiyas, '.$firstLabel]),
        Event::factory()->segmentOf($pageant, '60.00')->create(['name' => 'Hiyas, Final Q and A']),
    ];
}

/**
 * @return Testable<SegmentsRelationManager>
 */
function segmentsManager(Event $pageant): Testable
{
    return Livewire::test(SegmentsRelationManager::class, ['ownerRecord' => $pageant, 'pageClass' => ViewEvent::class]);
}

it('shows the Segments tab only on a pageant and hides sessions and rounds there', function (): void {
    actingAs(Support::user(Role::Organizer));
    $pageant = Event::factory()->pageant()->create();
    $plain = Event::factory()->create();
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create();

    expect(SegmentsRelationManager::canViewForRecord($pageant, ViewEvent::class))->toBeTrue()
        ->and(SegmentsRelationManager::canViewForRecord($plain, ViewEvent::class))->toBeFalse()
        ->and(SegmentsRelationManager::canViewForRecord($segment, ViewEvent::class))->toBeFalse()
        ->and(SessionsRelationManager::canViewForRecord($pageant, ViewEvent::class))->toBeFalse()
        ->and(RoundsRelationManager::canViewForRecord($pageant, ViewEvent::class))->toBeFalse()
        ->and(SessionsRelationManager::canViewForRecord($plain, ViewEvent::class))->toBeTrue()
        ->and(PointsTableRelationManager::canViewForRecord($segment, ViewEvent::class))->toBeFalse()
        ->and(PointsTableRelationManager::canViewForRecord($plain, ViewEvent::class))->toBeTrue();
});

it('lists the segments with weight, schedule, judges, volunteers and result state', function (): void {
    actingAs(Support::user(Role::Organizer));
    [$pageant, $talent, $final] = managedPageantWithTwoSegments();
    $final->forceFill(['locked_at' => now()])->save();
    EventSessionFactory::new()->forEvent($talent->id)->startingAt('2026-12-14 02:00:00', '2026-12-14 04:00:00')->createOne();
    VolunteerAssignment::query()->create(['event_id' => $talent->id, 'user_id' => UserFactory::new()->volunteer()->createOne()->id, 'is_primary' => true]);

    segmentsManager($pageant)
        ->assertOk()
        ->assertCanSeeTableRecords([$talent, $final])
        ->assertSee('Talent')
        ->assertSee('Final Q and A')
        ->assertSee('40.00')
        ->assertSee('10:00 AM')
        ->assertSee('Not scheduled')
        ->assertSee('Locked')
        ->assertSee('No result');
});

it('shows SSG no result for a segment whose result waits for review', function (): void {
    actingAs(Support::user(Role::Organizer));
    [$pageant, $talent] = managedPageantWithTwoSegments();
    ResultVersionFactory::new()->forEvent($talent->id)->submitted()->createOne();

    segmentsManager($pageant)
        ->assertTableColumnStateSet('result', 'No result', $talent)
        ->assertDontSee('Awaiting review');
});

it('encodes a segment name that contains markup', function (): void {
    actingAs(Support::user(Role::Organizer));
    [$pageant, $talent] = managedPageantWithTwoSegments();
    $talent->forceFill(['name' => 'Hiyas, <script>alert(1)</script>'])->save();

    segmentsManager($pageant)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('keeps the query count flat as segments are added', function (): void {
    actingAs(Support::user(Role::Organizer));
    [$few] = managedPageantWithTwoSegments();
    $many = Event::factory()->pageant()->create(['name' => 'Big']);

    for ($index = 1; $index <= 8; $index++) {
        $segment = Event::factory()->segmentOf($many, '10.00')->create(['name' => 'Big, Part '.$index]);
        EventSessionFactory::new()->forEvent($segment->id)->startingAt('2026-12-14 02:00:00', '2026-12-14 04:00:00')->createOne();
    }

    $small = QueryCounter::during(fn (): Testable => segmentsManager($few));
    $large = QueryCounter::during(fn (): Testable => segmentsManager($many));

    expect($large)->toBe($small);
});

it('opens the segments form with the 2026 Hiyas segments when the pageant has none', function (): void {
    actingAs(Support::user(Role::Organizer));
    $pageant = Event::factory()->pageant()->create(['name' => 'Hiyas']);

    segmentsManager($pageant)
        ->mountAction(TestAction::make('editSegments')->table())
        ->assertSchemaStateSet(function (array $state): array {
            $rows = array_values(is_array($state['segments'] ?? null) ? $state['segments'] : []);

            expect($rows)->toHaveCount(10)
                ->and($rows[0])->toEqual(['id' => null, 'label' => 'Hiyas on the Go', 'weight' => 1.2, 'is_judged' => false, 'cut_size' => null])
                ->and($rows[9])->toEqual(['id' => null, 'label' => 'Final Q and A', 'weight' => 60.0, 'is_judged' => true, 'cut_size' => null]);

            return [];
        });
});

it('opens the segments form filled with the current segments', function (): void {
    actingAs(Support::user(Role::Organizer));
    [$pageant, $talent] = managedPageantWithTwoSegments();

    segmentsManager($pageant)
        ->mountAction(TestAction::make('editSegments')->table())
        ->assertSchemaStateSet(function (array $state) use ($talent): array {
            $rows = array_values(is_array($state['segments'] ?? null) ? $state['segments'] : []);

            expect($rows[0])->toEqual(['id' => $talent->id, 'label' => 'Talent', 'weight' => 40.0, 'is_judged' => true, 'cut_size' => null]);

            return [];
        });
});

it('saves the edited segments through the save action', function (): void {
    actingAs(Support::user(Role::Organizer));
    $pageant = Event::factory()->pageant()->create(['name' => 'Hiyas']);

    segmentsManager($pageant)
        ->callAction(TestAction::make('editSegments')->table(), ['segments' => [
            ['id' => null, 'label' => 'Talent', 'weight' => '40'],
            ['id' => null, 'label' => 'Final Q and A', 'weight' => '60'],
        ]])
        ->assertHasNoFormErrors()
        ->assertNotified('Segments saved');

    expect(Event::query()->where('parent_event_id', $pageant->id)->orderBy('id')->pluck('name')->all())->toBe(['Hiyas, Talent', 'Hiyas, Final Q and A']);
});

it('refuses weights that do not total 100 and shows the reason', function (): void {
    actingAs(Support::user(Role::Organizer));
    $pageant = Event::factory()->pageant()->create(['name' => 'Hiyas']);

    segmentsManager($pageant)
        ->callAction(TestAction::make('editSegments')->table(), ['segments' => [
            ['id' => null, 'label' => 'Talent', 'weight' => '40'],
            ['id' => null, 'label' => 'Final Q and A', 'weight' => '50'],
        ]])
        ->assertNotified(Notification::make()->danger()->title('Validation failed')->body('Segment weights total 90. They must total 100.'));

    expect(Event::query()->where('parent_event_id', $pageant->id)->count())->toBe(0);
});

it('disables Edit segments with a hint once a segment result is approved', function (): void {
    actingAs(Support::user(Role::Organizer));
    [$pageant, $talent] = managedPageantWithTwoSegments();
    $talent->forceFill(['official_version_id' => Support::resultVersion($talent->id)])->save();

    segmentsManager($pageant)
        ->assertActionDisabled(TestAction::make('editSegments')->table())
        ->assertSee('locked because a segment result is approved');
});

it('makes the entries of a segment read-only with a hint', function (): void {
    actingAs(Support::user(Role::Organizer));
    [, $talent] = managedPageantWithTwoSegments();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $talent, 'pageClass' => EditEvent::class])
        ->assertActionHidden(TestAction::make('editEntries')->table())
        ->assertSee('Entries follow the pageant');
});

/**
 * @return array{0: int, 1: int, 2: int}
 */
function pageantWithJudgedSegmentsInUi(): array
{
    $first = JudgingWorld::scene(judges: 2, eventName: 'Hiyas, Talent');
    $second = JudgingWorld::scene(judges: 0, eventName: 'Hiyas, Final Q and A');
    $pageantId = EventFactory::new()->forEdition($first->editionId)->pageant()->createOne(['name' => 'Hiyas'])->id;
    DB::table('events')->where('id', $first->eventId)->update(['parent_event_id' => $pageantId, 'segment_weight' => '40.00']);
    DB::table('events')->where('id', $second->eventId)->update(['parent_event_id' => $pageantId, 'segment_weight' => '60.00']);

    return [$pageantId, $first->eventId, $second->eventId];
}

it('copies the judges to the chosen segments and opens the credential modal with the new PINs', function (): void {
    JudgingWorld::freezeClock();
    [$pageantId, $talent, $final] = pageantWithJudgedSegmentsInUi();
    actingAs(JudgingPageUsers::with('organizer'));
    $pageant = Event::query()->findOrFail($pageantId);

    segmentsManager($pageant)
        ->mountAction(TestAction::make('copyJudges')->table())
        ->assertSchemaStateSet(function (array $state) use ($talent, $final): array {
            expect(count(is_array($state['judge_ids'] ?? null) ? $state['judge_ids'] : []))->toBe(2)
                ->and(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, is_array($state['segment_ids'] ?? null) ? $state['segment_ids'] : []))->toBe([$talent, $final]);

            return [];
        })
        ->callMountedAction()
        ->assertNotified('2 judge seats created')
        ->assertActionMounted('credentialModal');

    expect(JudgeAssignment::query()->whereNull('removed_at')->count())->toBe(4);
});

it('refuses the judge copy when a tabulator forges the call', function (): void {
    JudgingWorld::freezeClock();
    [$pageantId] = pageantWithJudgedSegmentsInUi();
    actingAs(JudgingPageUsers::with('tabulator'));
    $pageant = Event::query()->findOrFail($pageantId);

    segmentsManager($pageant)
        ->assertActionHidden(TestAction::make('copyJudges')->table())
        ->call('mountAction', 'copyJudges', [], ['table' => true])
        ->assertActionNotMounted('copyJudges');

    expect(JudgeAssignment::query()->count())->toBe(2);
});
