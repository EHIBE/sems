<?php

declare(strict_types=1);

use App\Features\Events\Actions\SaveSegmentsAction;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Contracts\JudgeScoreGuard;
use App\Features\Events\DTOs\SaveSegmentsData;
use App\Features\Events\DTOs\SegmentInputData;
use App\Features\Events\Events\JudgedEventSaved;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\Queries\NoJudgeScores;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FailingAuditRecorder;
use App\Features\Events\Tests\Support\FakeEventResultGuard;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\Event as EventBus;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

/**
 * @param  list<array{0: string, 1: int, 2?: int}>  $rows
 */
function segmentsInput(Event $pageant, array $rows): SaveSegmentsData
{
    return new SaveSegmentsData($pageant->id, array_map(
        static fn (array $row): SegmentInputData => new SegmentInputData($row[2] ?? null, $row[0], $row[1]),
        $rows,
    ));
}

function hiyasPageant(): Event
{
    $pageant = Event::factory()->pageant()->create(['name' => 'Hiyas ng NDDU: Binibini']);
    EventEntry::factory()->forEvent($pageant->id)->count(2)->create();

    return $pageant;
}

it('creates the segments of a pageant with their weights, entries and an audit row', function (): void {
    EventBus::fake([JudgedEventSaved::class]);
    $pageant = hiyasPageant();

    $ids = app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), segmentsInput($pageant, [
        ['Talent', 4000],
        ['Final Q and A', 6000],
    ]));

    $segments = Event::query()->whereIn('id', $ids)->orderBy('id')->get();

    expect($segments->pluck('name')->all())->toBe(['Hiyas ng NDDU: Binibini, Talent', 'Hiyas ng NDDU: Binibini, Final Q and A'])
        ->and($segments->map(fn (Event $segment): ?int => $segment->segmentWeightHundredths())->all())->toBe([4000, 6000])
        ->and($segments->every(fn (Event $segment): bool => $segment->is_judged && $segment->parent_event_id === $pageant->id && $segment->category_id === $pageant->category_id))->toBeTrue()
        ->and(EventEntry::query()->whereIn('event_id', $ids)->count())->toBe(4);

    EventBus::assertDispatchedTimes(JudgedEventSaved::class, 2);

    $audit = Support::audit('event.updated');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_id'])->toBe($pageant->id)
        ->and($audit[0]['before'])->toBe(['segments' => []])
        ->and($audit[0]['after'])->toBe(['segments' => [['label' => 'Talent', 'weight' => '40.00'], ['label' => 'Final Q and A', 'weight' => '60.00']]]);
});

it('saves and audits a cut and refuses a cut the pageant cannot make', function (): void {
    $pageant = hiyasPageant();
    $input = static fn (?int $cut, bool $onLast = false): SaveSegmentsData => new SaveSegmentsData($pageant->id, [
        new SegmentInputData(null, 'Talent', 4000, cutSize: $onLast ? null : $cut),
        new SegmentInputData(null, 'Final Q and A', 6000, cutSize: $onLast ? $cut : null),
    ]);

    foreach ([[0, false], [3, false], [1, true]] as [$cut, $onLast]) {
        Thrown::by(fn (): array => app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), $input($cut, $onLast)), InvalidSegmentException::class);
    }

    $ids = app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), $input(1));

    expect(Event::query()->whereKey($ids[0])->value('cut_size'))->toBe(1)
        ->and(Support::audit('event.updated')[0]['after'])->toBe(['segments' => [['label' => 'Talent', 'weight' => '40.00', 'cut' => 1], ['label' => 'Final Q and A', 'weight' => '60.00']]]);
});

it('refuses weights that do not total 100', function (): void {
    $pageant = hiyasPageant();

    $exception = Thrown::by(
        fn (): array => app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), segmentsInput($pageant, [['Talent', 4000], ['Final Q and A', 5500]])),
        InvalidSegmentException::class,
    );

    expect($exception->problemDetail())->toBe('Segment weights total 95. They must total 100.')
        ->and($pageant->segments()->count())->toBe(0);
});

it('refuses a duplicate segment name and a missing name', function (string $second): void {
    $pageant = hiyasPageant();

    expect(fn (): array => app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), segmentsInput($pageant, [['Talent', 5000], [$second, 5000]])))
        ->toThrow(InvalidSegmentException::class);
})->with(['duplicate' => 'talent', 'blank' => '  ']);

it('refuses segments on an event that is not a pageant and on a segment', function (): void {
    $plain = Event::factory()->create();
    $pageant = hiyasPageant();
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create();

    foreach ([$plain, $segment] as $target) {
        expect(fn (): array => app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), segmentsInput($target, [['Talent', 10000]])))
            ->toThrow(InvalidSegmentException::class, 'Only a pageant has segments. Turn on Pageant for this event first.');
    }
});

it('updates weights and names and removes a segment without results', function (): void {
    $pageant = hiyasPageant();
    $talent = Event::factory()->segmentOf($pageant, '40.00')->create(['name' => 'Hiyas ng NDDU: Binibini, Talent']);
    $gown = Event::factory()->segmentOf($pageant, '60.00')->create(['name' => 'Hiyas ng NDDU: Binibini, Evening Gown']);

    app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), segmentsInput($pageant, [['Talent Show', 10000, $talent->id]]));

    expect($talent->refresh()->name)->toBe('Hiyas ng NDDU: Binibini, Talent Show')
        ->and($talent->segmentWeightHundredths())->toBe(10000)
        ->and(Event::query()->find($gown->id))->toBeNull();
});

it('refuses to remove a segment that has results', function (): void {
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $pageant = hiyasPageant();
    $talent = Event::factory()->segmentOf($pageant, '40.00')->create(['name' => 'Hiyas ng NDDU: Binibini, Talent']);
    Event::factory()->segmentOf($pageant, '60.00')->create(['name' => 'Hiyas ng NDDU: Binibini, Final']);

    expect(fn (): array => app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), segmentsInput($pageant, [['Talent', 10000, $talent->id]])))
        ->toThrow(EventHasResultsException::class);
});

it('locks the segment list and weights once a segment result is approved', function (): void {
    $pageant = hiyasPageant();
    $talent = Event::factory()->segmentOf($pageant, '40.00')->create(['name' => 'Hiyas ng NDDU: Binibini, Talent']);
    $final = Event::factory()->segmentOf($pageant, '60.00')->create(['name' => 'Hiyas ng NDDU: Binibini, Final']);
    $talent->forceFill(['official_version_id' => Support::resultVersion($talent->id)])->save();
    $action = app(SaveSegmentsAction::class);
    $organizer = Support::actor(Role::Organizer);

    expect(fn (): array => $action->execute($organizer, segmentsInput($pageant, [['Talent', 5000, $talent->id], ['Final', 5000, $final->id]])))
        ->toThrow(InvalidSegmentException::class, 'The segments and their weights lock once a segment result is approved.');

    expect($action->execute($organizer, segmentsInput($pageant, [['Talent', 4000, $talent->id], ['Final', 6000, $final->id]])))->toBe([$talent->id, $final->id])
        ->and(Support::audit('event.updated'))->toBe([]);
});

it('refuses a segment id of another pageant', function (): void {
    $pageant = hiyasPageant();
    $other = Event::factory()->pageant()->create();
    $foreign = Event::factory()->segmentOf($other, '100.00')->create();

    expect(fn (): array => app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), segmentsInput($pageant, [['Talent', 10000, $foreign->id]])))
        ->toThrow(InvalidSegmentException::class, 'A segment does not belong to this pageant.');
});

it('refuses roles that may not manage events and audits the attempt', function (Role $role): void {
    $pageant = hiyasPageant();

    expect(fn (): array => app(SaveSegmentsAction::class)->execute(Support::actor($role), segmentsInput($pageant, [['Talent', 10000]])))
        ->toThrow(ForbiddenException::class);

    expect($pageant->segments()->count())->toBe(0)
        ->and(Support::audit('auth.denied'))->toHaveCount(1);
})->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('rolls back every segment when the audit row fails', function (): void {
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);
    $pageant = hiyasPageant();

    expect(fn (): array => app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), segmentsInput($pageant, [['Talent', 10000]])))
        ->toThrow(RuntimeException::class);

    expect(Event::query()->where('parent_event_id', $pageant->id)->count())->toBe(0)
        ->and(EventEntry::query()->where('event_id', '!=', $pageant->id)->count())->toBe(0);
});

it('creates a segment that is not judged without starting its judging setup and audits the choice', function (): void {
    EventBus::fake([JudgedEventSaved::class]);
    $pageant = hiyasPageant();

    $ids = app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), new SaveSegmentsData($pageant->id, [
        new SegmentInputData(null, 'Hiyas on the Go', 4000, false),
        new SegmentInputData(null, 'Final Q and A', 6000),
    ]));

    expect(Event::query()->whereIn('id', $ids)->orderBy('id')->pluck('is_judged')->all())->toBe([false, true])
        ->and(CanonicalJson::of(Support::audit('event.updated')[0]['after']))->toBe(CanonicalJson::of(['segments' => [
            ['label' => 'Hiyas on the Go', 'weight' => '40.00', 'judged' => false],
            ['label' => 'Final Q and A', 'weight' => '60.00'],
        ]]));

    EventBus::assertDispatchedTimes(JudgedEventSaved::class, 1);
});

it('switches a segment to judged and starts its judging setup', function (): void {
    EventBus::fake([JudgedEventSaved::class]);
    $pageant = hiyasPageant();
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create(['name' => 'Hiyas ng NDDU: Binibini, Hiyas on the Go', 'is_judged' => false]);

    app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), new SaveSegmentsData($pageant->id, [new SegmentInputData($segment->id, 'Hiyas on the Go', 10000, true)]));

    expect($segment->refresh()->is_judged)->toBeTrue();
    EventBus::assertDispatched(JudgedEventSaved::class, fn (JudgedEventSaved $saved): bool => $saved->eventId === $segment->id);
});

it('locks the judged choice of a segment once it has results or judge scores', function (EventResultGuard $results, JudgeScoreGuard $judgeScores): void {
    app()->instance(EventResultGuard::class, $results);
    app()->instance(JudgeScoreGuard::class, $judgeScores);

    $pageant = hiyasPageant();
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create(['name' => 'Hiyas ng NDDU: Binibini, Talent']);

    expect(fn (): array => app(SaveSegmentsAction::class)->execute(Support::actor(Role::Organizer), new SaveSegmentsData($pageant->id, [new SegmentInputData($segment->id, 'Talent', 10000, false)])))
        ->toThrow(EventHasResultsException::class, 'This event has results, so it can no longer be switched between judged and not judged.');

    expect($segment->refresh()->is_judged)->toBeTrue();
})->with([
    'a result version or forfeit report' => fn (): array => [new FakeEventResultGuard(true), new NoJudgeScores],
    'judge scores' => fn (): array => [new FakeEventResultGuard(false), new class implements JudgeScoreGuard
    {
        public function hasJudgeScores(int $eventId): bool
        {
            return true;
        }
    }],
]);
