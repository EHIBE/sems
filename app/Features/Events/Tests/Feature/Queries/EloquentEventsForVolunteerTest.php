<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\DTOs\VolunteerAssignmentData;
use App\Features\Events\DTOs\VolunteerEventData;
use App\Features\Events\Enums\VolunteerBucket;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Models\Queries\EloquentEventsForVolunteer;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use Database\Factories\CategoryFactory;
use Database\Factories\DepartmentFactory;
use Database\Factories\UserFactory;
use Database\Factories\VenueFactory;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<int, array{0: string, 1?: string|null}>  $sessions
 */
function assignedEvent(int $userId, string $name, array $sessions = [], bool $locked = false, bool $primary = false): Event
{
    $factory = Event::factory();
    $event = $locked ? $factory->locked()->create(['name' => $name]) : $factory->create(['name' => $name]);

    foreach ($sessions as $session) {
        EventSession::factory()->forEvent($event->id)->startingAt($session[0], $session[1] ?? null)->create();
    }

    $assignment = VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($userId);
    ($primary ? $assignment->primary() : $assignment)->create();

    return $event;
}

/**
 * @return array<int, string>
 */
function namesIn(VolunteerBucket $bucket, int $userId): array
{
    return array_map(
        fn (VolunteerAssignmentData $assignment): string => $assignment->eventName,
        app(EventsForVolunteer::class)->assignments($userId, $bucket),
    );
}

function editionQueryCount(): int
{
    $count = 0;

    foreach (DB::getQueryLog() as $entry) {
        $sql = $entry['query'];

        if (str_contains($sql, '"editions"') || str_contains($sql, '`editions`')) {
            $count++;
        }
    }

    return $count;
}

beforeEach(function (): void {
    Support::freezeClock('2026-12-14 04:00:00');
});

it('binds the volunteer contract to the Eloquent implementation', function (): void {
    Support::useEdition(Support::edition());

    expect(app(EventsForVolunteer::class))->toBeInstanceOf(EloquentEventsForVolunteer::class);
});

it('puts an event with a session today in the Today list', function (string $startsAt): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Basketball', [[$startsAt]]);

    expect(namesIn(VolunteerBucket::Today, $volunteer->id))->toBe(['Basketball'])
        ->and(namesIn(VolunteerBucket::Upcoming, $volunteer->id))->toBe([])
        ->and(namesIn(VolunteerBucket::Finished, $volunteer->id))->toBe([]);
})->with([
    'the first minute of the Manila day' => '2026-12-13 16:00:00',
    'this morning in Manila' => '2026-12-14 00:00:00',
    'the last minute of the Manila day' => '2026-12-14 15:59:00',
]);

it('keeps an event in the Today list while a session that started earlier is in progress', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Debate', [['2026-12-12 02:00:00', '2026-12-14 10:00:00']]);

    expect(namesIn(VolunteerBucket::Today, $volunteer->id))->toBe(['Debate']);
});

it('puts an event whose next session is after today in the Upcoming list', function (string $startsAt): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Chess', [[$startsAt]]);

    expect(namesIn(VolunteerBucket::Upcoming, $volunteer->id))->toBe(['Chess'])
        ->and(namesIn(VolunteerBucket::Today, $volunteer->id))->toBe([]);
})->with([
    'the first minute of tomorrow in Manila' => '2026-12-14 16:00:00',
    'next week' => '2026-12-21 01:00:00',
]);

it('puts an event without sessions in the Upcoming list', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Talumpati');

    expect(namesIn(VolunteerBucket::Upcoming, $volunteer->id))->toBe(['Talumpati']);
});

it('puts an event whose sessions are all before today in the Finished list', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Darts', [['2026-12-12 01:00:00'], ['2026-12-13 15:59:00']]);

    expect(namesIn(VolunteerBucket::Finished, $volunteer->id))->toBe(['Darts'])
        ->and(namesIn(VolunteerBucket::Today, $volunteer->id))->toBe([])
        ->and(namesIn(VolunteerBucket::Upcoming, $volunteer->id))->toBe([]);
});

it('puts a locked event in the Finished list even when sessions remain', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Softball', [['2026-12-14 01:00:00'], ['2026-12-20 01:00:00']], locked: true);

    expect(namesIn(VolunteerBucket::Finished, $volunteer->id))->toBe(['Softball'])
        ->and(namesIn(VolunteerBucket::Today, $volunteer->id))->toBe([])
        ->and(namesIn(VolunteerBucket::Upcoming, $volunteer->id))->toBe([]);
});

it('prefers Today over Upcoming and Upcoming over Finished when sessions mix', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Volleyball', [['2026-12-12 01:00:00'], ['2026-12-14 01:00:00'], ['2026-12-18 01:00:00']]);
    assignedEvent($volunteer->id, 'Futsal', [['2026-12-12 01:00:00'], ['2026-12-18 01:00:00']]);

    expect(namesIn(VolunteerBucket::Today, $volunteer->id))->toBe(['Volleyball'])
        ->and(namesIn(VolunteerBucket::Upcoming, $volunteer->id))->toBe(['Futsal'])
        ->and(namesIn(VolunteerBucket::Finished, $volunteer->id))->toBe([]);
});

it('returns every assignment without a bucket, soonest next session first and events with nothing ahead last', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Zumba', [['2026-12-20 01:00:00']]);
    assignedEvent($volunteer->id, 'Archery', [['2026-12-14 01:00:00']]);
    assignedEvent($volunteer->id, 'Badminton', [['2026-12-20 01:00:00']]);
    assignedEvent($volunteer->id, 'Cycling', [['2026-12-10 01:00:00']], locked: true);

    $names = array_map(
        fn (VolunteerAssignmentData $assignment): string => $assignment->eventName,
        app(EventsForVolunteer::class)->assignments($volunteer->id),
    );

    expect($names)->toBe(['Archery', 'Badminton', 'Zumba', 'Cycling']);
});

it('describes each assignment with category, primary flag, next session, venue and lock', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $event = Event::factory()->inCategory($category->id)->create(['name' => 'Basketball']);
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->primary()->create();
    EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->atVenue($venue->id)->create();
    EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 00:00:00')->create();

    $assignments = app(EventsForVolunteer::class)->assignments($volunteer->id);

    expect($assignments)->toHaveCount(1)
        ->and($assignments[0]->eventId)->toBe($event->id)
        ->and($assignments[0]->eventName)->toBe('Basketball')
        ->and($assignments[0]->categoryName)->toBe('Sports')
        ->and($assignments[0]->isPrimary)->toBeTrue()
        ->and($assignments[0]->nextStartsAt?->utc()->format('Y-m-d H:i'))->toBe('2026-12-14 00:00')
        ->and($assignments[0]->venueName)->toBeNull()
        ->and($assignments[0]->isLocked)->toBeFalse();
});

it('flags the assignments of a rehearsal edition and leaves the real ones unflagged', function (): void {
    $real = Support::edition(EditionKind::Real, EditionStatus::Active, 'Real');
    $rehearsal = Support::edition(EditionKind::Rehearsal, EditionStatus::Draft, 'Rehearsal');
    Support::useEdition($real, $rehearsal);
    $volunteer = UserFactory::new()->volunteer()->createOne();

    foreach ([[$real->id, 'Official event'], [$rehearsal->id, 'Practice event']] as [$editionId, $name]) {
        $event = Event::factory()->forEdition($editionId)->create(['name' => $name]);
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->create();
    }

    $flags = [];

    foreach (app(EventsForVolunteer::class)->assignments($volunteer->id) as $assignment) {
        $flags[$assignment->eventName] = $assignment->editionIsRehearsal;
    }

    expect($flags)->toBe(['Official event' => false, 'Practice event' => true]);
});

it('keeps the rehearsal flag when a bucket is asked for', function (): void {
    $rehearsal = Support::edition(EditionKind::Rehearsal, EditionStatus::Active, 'Rehearsal');
    Support::useEdition($rehearsal);
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $event = Event::factory()->forEdition($rehearsal->id)->create(['name' => 'Practice event']);
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->create();
    EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->create();

    $assignments = app(EventsForVolunteer::class)->assignments($volunteer->id, VolunteerBucket::Today);

    expect($assignments)->toHaveCount(1)
        ->and($assignments[0]->editionIsRehearsal)->toBeTrue();
});

it('reads the editions once however many events the volunteer has', function (): void {
    $rehearsal = Support::edition(EditionKind::Rehearsal, EditionStatus::Draft, 'Rehearsal');
    $volunteer = UserFactory::new()->volunteer()->createOne();

    foreach (['Chess', 'Darts', 'Futsal', 'Soccer'] as $name) {
        $event = Event::factory()->forEdition($rehearsal->id)->create(['name' => $name]);
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->create();
    }

    DB::enableQueryLog();
    $assignments = app(EventsForVolunteer::class)->assignments($volunteer->id);
    $editionQueries = editionQueryCount();
    DB::disableQueryLog();

    expect($assignments)->toHaveCount(4)
        ->and(array_map(fn (VolunteerAssignmentData $assignment): bool => $assignment->editionIsRehearsal, $assignments))->toBe([true, true, true, true])
        ->and($editionQueries)->toBe(1);
});

it('uses the venue of the next session', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $venue = VenueFactory::new()->createOne(['name' => 'Open Field']);
    $event = assignedEvent($volunteer->id, 'Soccer', [['2026-12-14 06:00:00']]);
    EventSession::query()->where('event_id', $event->id)->update(['venue_id' => $venue->id]);

    $assignments = app(EventsForVolunteer::class)->assignments($volunteer->id);

    expect($assignments[0]->venueName)->toBe('Open Field');
});

it('returns only the assignments of the volunteer and skips deleted events', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $other = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Mine');
    assignedEvent($other->id, 'Theirs');
    $deleted = assignedEvent($volunteer->id, 'Deleted');
    $deleted->delete();

    $names = array_map(
        fn (VolunteerAssignmentData $assignment): string => $assignment->eventName,
        app(EventsForVolunteer::class)->assignments($volunteer->id),
    );

    expect($names)->toBe(['Mine'])
        ->and(app(EventsForVolunteer::class)->assignments(999))->toBe([]);
});

it('ignores deleted sessions when it sorts an event into a bucket', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $event = assignedEvent($volunteer->id, 'Tennis', [['2026-12-12 01:00:00']]);
    $future = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-20 01:00:00')->create();
    $future->delete();

    expect(namesIn(VolunteerBucket::Finished, $volunteer->id))->toBe(['Tennis']);
});

it('tells whether a volunteer is assigned to an event', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $other = UserFactory::new()->volunteer()->createOne();
    $event = assignedEvent($volunteer->id, 'Basketball');
    $deleted = assignedEvent($volunteer->id, 'Deleted');
    $deleted->delete();

    $contract = app(EventsForVolunteer::class);

    expect($contract->isAssigned($volunteer->id, $event->id))->toBeTrue()
        ->and($contract->isAssigned($other->id, $event->id))->toBeFalse()
        ->and($contract->isAssigned($volunteer->id, $deleted->id))->toBeFalse()
        ->and($contract->isAssigned($volunteer->id, 999))->toBeFalse();
});

it('lists the volunteers assigned to an event, lowest user id first', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $users = UserFactory::new()->volunteer()->createMany(4)->all();
    $ids = array_map(fn (User $user): int => $user->id, $users);
    sort($ids);

    foreach ([$ids[2], $ids[0], $ids[3], $ids[1]] as $userId) {
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($userId)->create();
    }

    $assigned = app(EventsForVolunteer::class)->assignedUserIds($event->id);

    expect($assigned)->toBe($ids);
});

it('lists the primary and the other volunteers and leaves out nobody who is assigned', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $primary = UserFactory::new()->volunteer()->createOne();
    $regular = UserFactory::new()->volunteer()->createOne();
    $inactive = UserFactory::new()->volunteer()->inactive()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($primary->id)->primary()->create();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($regular->id)->create();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($inactive->id)->create();

    expect(app(EventsForVolunteer::class)->assignedUserIds($event->id))->toBe([$primary->id, $regular->id, $inactive->id]);
});

it('leaves out the volunteers of other events', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $other = Event::factory()->create();
    $mine = UserFactory::new()->volunteer()->createOne();
    $theirs = UserFactory::new()->volunteer()->createOne();
    $both = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($mine->id)->create();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($both->id)->create();
    VolunteerAssignment::factory()->forEvent($other->id)->forVolunteer($theirs->id)->create();
    VolunteerAssignment::factory()->forEvent($other->id)->forVolunteer($both->id)->create();

    $contract = app(EventsForVolunteer::class);

    expect($contract->assignedUserIds($event->id))->toBe([$mine->id, $both->id])
        ->and($contract->assignedUserIds($other->id))->toBe([$theirs->id, $both->id]);
});

it('returns an empty list for an event without volunteers or an unknown id', function (int $offset): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $contract = app(EventsForVolunteer::class);

    expect($contract->assignedUserIds($event->id))->toBe([])
        ->and($contract->assignedUserIds($event->id + $offset))->toBe([]);
})->with([
    'the next id' => 1,
    'a far id' => 9999,
]);

it('returns an empty list for zero and a negative id', function (int $eventId): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    assignedEvent($volunteer->id, 'Basketball');

    expect(app(EventsForVolunteer::class)->assignedUserIds($eventId))->toBe([]);
})->with([
    'zero' => 0,
    'negative' => -1,
]);

it('no longer lists a volunteer whose assignment was removed', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $kept = UserFactory::new()->volunteer()->createOne();
    $removed = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($kept->id)->create();
    $assignment = VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($removed->id)->create();

    expect(app(EventsForVolunteer::class)->assignedUserIds($event->id))->toBe([$kept->id, $removed->id]);

    $assignment->delete();

    expect(app(EventsForVolunteer::class)->assignedUserIds($event->id))->toBe([$kept->id]);
});

it('lists no volunteers for a deleted event, matching who counts as assigned', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $event = assignedEvent($volunteer->id, 'Basketball');
    $contract = app(EventsForVolunteer::class);

    expect($contract->assignedUserIds($event->id))->toBe([$volunteer->id])
        ->and($contract->isAssigned($volunteer->id, $event->id))->toBeTrue();

    $event->delete();

    expect($contract->assignedUserIds($event->id))->toBe([])
        ->and($contract->isAssigned($volunteer->id, $event->id))->toBeFalse();
});

it('lists the volunteers of an event with a single query', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();

    foreach (UserFactory::new()->volunteer()->createMany(3) as $volunteer) {
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->create();
    }

    $contract = app(EventsForVolunteer::class);

    DB::enableQueryLog();
    $assigned = $contract->assignedUserIds($event->id);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($assigned)->toHaveCount(3)
        ->and($queries)->toHaveCount(1);
});

it('returns whole numbers for the ids', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $volunteer = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->create();

    $assigned = app(EventsForVolunteer::class)->assignedUserIds($event->id);

    expect($assigned)->toBe([$volunteer->id])
        ->and($assigned[0])->toBeInt();
});

it('returns the full event detail of an assigned event only', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $other = UserFactory::new()->volunteer()->createOne();
    $event = assignedEvent($volunteer->id, 'Basketball', [['2026-12-14 06:00:00']]);
    $department = DepartmentFactory::new()->createOne(['code' => 'BC']);
    EventEntry::factory()->forEvent($event->id)->forDepartment($department->id)->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();

    $detail = app(EventsForVolunteer::class)->find($volunteer->id, $event->id);

    expect($detail)->toBeInstanceOf(VolunteerEventData::class)
        ->and($detail?->event->name)->toBe('Basketball')
        ->and($detail?->sessions)->toHaveCount(1)
        ->and($detail?->entries)->toHaveCount(1)
        ->and($detail?->entries[0]->departmentCode)->toBe('BC')
        ->and($detail?->pointsTable->tenthsByRank)->toBe([1 => 100]);
    expect(app(EventsForVolunteer::class)->find($other->id, $event->id))->toBeNull()
        ->and(app(EventsForVolunteer::class)->find($volunteer->id, 999))->toBeNull();
});

it('returns no detail for a deleted event', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $event = assignedEvent($volunteer->id, 'Basketball');
    $event->delete();

    expect(app(EventsForVolunteer::class)->find($volunteer->id, $event->id))->toBeNull();
});
