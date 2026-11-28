<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\DTOs\AssignedRoundData;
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
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Database\Factories\TeamFactory;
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
    $event = Event::factory()->inCategory($category->id)->createOne(['name' => 'Basketball']);
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->primary()->createOne();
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
        $event = Event::factory()->forEdition($editionId)->createOne(['name' => $name]);
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->createOne();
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
    $event = Event::factory()->forEdition($rehearsal->id)->createOne(['name' => 'Practice event']);
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->createOne();
    EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->create();

    $assignments = app(EventsForVolunteer::class)->assignments($volunteer->id, VolunteerBucket::Today);

    expect($assignments)->toHaveCount(1)
        ->and($assignments[0]->editionIsRehearsal)->toBeTrue();
});

it('reads the editions once however many events the volunteer has', function (): void {
    $rehearsal = Support::edition(EditionKind::Rehearsal, EditionStatus::Draft, 'Rehearsal');
    $volunteer = UserFactory::new()->volunteer()->createOne();

    foreach (['Chess', 'Darts', 'Futsal', 'Soccer'] as $name) {
        $event = Event::factory()->forEdition($rehearsal->id)->createOne(['name' => $name]);
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->createOne();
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
        ->and(app(EventsForVolunteer::class)->assignments($other->id + 1))->toBe([]);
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
        ->and($contract->isAssigned($volunteer->id, $deleted->id + 1))->toBeFalse();
});

it('lists the volunteers assigned to an event, lowest user id first', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->createOne();
    $users = UserFactory::new()->volunteer()->createMany(4)->all();
    $ids = array_map(fn (User $user): int => $user->id, $users);
    sort($ids);

    foreach ([$ids[2], $ids[0], $ids[3], $ids[1]] as $userId) {
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($userId)->createOne();
    }

    $assigned = app(EventsForVolunteer::class)->assignedUserIds($event->id);

    expect($assigned)->toBe($ids);
});

it('lists the primary and the other volunteers and leaves out nobody who is assigned', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->createOne();
    $primary = UserFactory::new()->volunteer()->createOne();
    $regular = UserFactory::new()->volunteer()->createOne();
    $inactive = UserFactory::new()->volunteer()->inactive()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($primary->id)->primary()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($regular->id)->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($inactive->id)->createOne();

    expect(app(EventsForVolunteer::class)->assignedUserIds($event->id))->toBe([$primary->id, $regular->id, $inactive->id]);
});

it('leaves out the volunteers of other events', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->createOne();
    $other = Event::factory()->createOne();
    $mine = UserFactory::new()->volunteer()->createOne();
    $theirs = UserFactory::new()->volunteer()->createOne();
    $both = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($mine->id)->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($both->id)->createOne();
    VolunteerAssignment::factory()->forEvent($other->id)->forVolunteer($theirs->id)->createOne();
    VolunteerAssignment::factory()->forEvent($other->id)->forVolunteer($both->id)->createOne();

    $contract = app(EventsForVolunteer::class);

    expect($contract->assignedUserIds($event->id))->toBe([$mine->id, $both->id])
        ->and($contract->assignedUserIds($other->id))->toBe([$theirs->id, $both->id]);
});

it('returns an empty list for an event without volunteers or an unknown id', function (int $offset): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->createOne();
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
    $event = Event::factory()->createOne();
    $kept = UserFactory::new()->volunteer()->createOne();
    $removed = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($kept->id)->createOne();
    $assignment = VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($removed->id)->createOne();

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
    $event = Event::factory()->createOne();

    foreach (UserFactory::new()->volunteer()->createMany(3) as $volunteer) {
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->createOne();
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
    $event = Event::factory()->createOne();
    $volunteer = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->createOne();

    $assigned = app(EventsForVolunteer::class)->assignedUserIds($event->id);

    expect($assigned)->toBe([$volunteer->id])
        ->and($assigned[0])->toBeInt();
});

it('returns the full event detail of an assigned event only', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $other = UserFactory::new()->volunteer()->createOne();
    $event = assignedEvent($volunteer->id, 'Basketball', [['2026-12-14 06:00:00']]);
    $team = TeamFactory::new()->createOne(['code' => 'BC']);
    EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->createOne();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();

    $detail = app(EventsForVolunteer::class)->find($volunteer->id, $event->id);

    expect($detail)->toBeInstanceOf(VolunteerEventData::class)
        ->and($detail?->event->name)->toBe('Basketball')
        ->and($detail?->sessions)->toHaveCount(1)
        ->and($detail?->entries)->toHaveCount(1)
        ->and($detail?->entries[0]->teamCode)->toBe('BC')
        ->and($detail?->pointsTable->tenthsByRank)->toBe([1 => 100]);
    expect(app(EventsForVolunteer::class)->find($other->id, $event->id))->toBeNull()
        ->and(app(EventsForVolunteer::class)->find($volunteer->id, $event->id + 1))->toBeNull();
});

it('returns no detail for a deleted event', function (): void {
    Support::useEdition(Support::edition());
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $event = assignedEvent($volunteer->id, 'Basketball');
    $event->delete();

    expect(app(EventsForVolunteer::class)->find($volunteer->id, $event->id))->toBeNull();
});

it('lists one card per assigned round in the bucket of its own day, with the matchup and venue', function (): void {
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $event = Event::factory()->createOne(['name' => 'Basketball (Men)']);
    $ceat = EventEntry::factory()->forEvent($event->id)->forTeam(TeamFactory::new()->createOne(['code' => 'CEAT'])->id)->createOne();
    $shs = EventEntry::factory()->forEvent($event->id)->forTeam(TeamFactory::new()->createOne(['code' => 'SHS'])->id)->createOne();
    $court = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $today = RoundFactory::new()->forEvent($event->id)->inSequence(1)->match()
        ->scheduled(new CarbonImmutable('2026-12-14 01:00:00'), null, '1', $court->id)->createOne(['name' => 'Round 1']);
    RoundSideFactory::new()->forRound($today->id, 1)->entry($ceat->id)->create();
    RoundSideFactory::new()->forRound($today->id, 2)->entry($shs->id)->create();
    $later = RoundFactory::new()->forEvent($event->id)->inSequence(2)->match()
        ->scheduled(new CarbonImmutable('2026-12-17 01:00:00'), null, '4')->createOne(['name' => 'Round 2']);
    RoundSideFactory::new()->forRound($later->id, 1)->create(['source_round_id' => $today->id, 'source_outcome' => 'winner']);
    RoundSideFactory::new()->forRound($later->id, 2)->entry($shs->id)->create();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->forRound($today->id)->primary()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->forRound($later->id)->createOne();
    $reader = app(EventsForVolunteer::class);

    $todayList = $reader->assignments($volunteer->id, VolunteerBucket::Today);
    $upcomingList = $reader->assignments($volunteer->id, VolunteerBucket::Upcoming);

    expect($todayList)->toHaveCount(1)
        ->and($todayList[0]->isWholeEvent)->toBeFalse()
        ->and($todayList[0]->isPrimary)->toBeTrue()
        ->and($todayList[0]->venueName)->toBe('Covered Area 1')
        ->and($todayList[0]->days)->toBe('Day 1 to Day 4')
        ->and(array_map(static fn (AssignedRoundData $round): ?string => $round->matchup(), $todayList[0]->rounds))->toBe(['CEAT vs SHS'])
        ->and($upcomingList)->toHaveCount(1)
        ->and(array_map(static fn (AssignedRoundData $round): ?string => $round->matchup(), $upcomingList[0]->rounds))->toBe(['Winner of Round 1 vs SHS'])
        ->and($reader->assignments($volunteer->id, VolunteerBucket::Finished))->toBe([]);
});

it('keeps an event in a bucket for its whole-event volunteer and lists none of its rounds there', function (): void {
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $event = assignedEvent($volunteer->id, 'Hip hop', [['2026-12-14 02:00:00']]);

    $today = app(EventsForVolunteer::class)->assignments($volunteer->id, VolunteerBucket::Today);

    expect($today)->toHaveCount(1)
        ->and($today[0]->eventId)->toBe($event->id)
        ->and($today[0]->isWholeEvent)->toBeTrue()
        ->and($today[0]->rounds)->toBe([]);
});

it('lists every assigned round of a volunteer by start time with its event, day and matchup in a constant number of queries', function (): void {
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $other = UserFactory::new()->volunteer()->createOne();
    $names = [];

    foreach (['Volleyball' => '2026-12-16 01:00:00', 'Basketball' => '2026-12-15 01:00:00', 'Futsal' => '2026-12-14 01:00:00'] as $name => $startsAt) {
        $event = Event::factory()->createOne(['name' => $name]);
        $home = EventEntry::factory()->forEvent($event->id)->createOne();
        $away = EventEntry::factory()->forEvent($event->id)->createOne();
        $round = RoundFactory::new()->forEvent($event->id)->inSequence(1)->match()->scheduled(new CarbonImmutable($startsAt), null, '1')->createOne(['name' => 'Round 1']);
        RoundSideFactory::new()->forRound($round->id, 1)->entry($home->id)->create();
        RoundSideFactory::new()->forRound($round->id, 2)->entry($away->id)->create();
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->forRound($round->id)->createOne();
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($other->id)->forRound($round->id)->createOne();
        $names[] = $name;
    }

    DB::enableQueryLog();
    $rounds = app(EventsForVolunteer::class)->assignedRounds($volunteer->id);
    $queries = count(DB::getQueryLog());

    expect(array_map(static fn (AssignedRoundData $round): string => $round->eventName, $rounds))->toBe(['Futsal', 'Basketball', 'Volleyball'])
        ->and($rounds[0]->dayNumber)->toBe('1.0')
        ->and($rounds[0]->matchup())->toContain(' vs ')
        ->and($queries)->toBeLessThanOrEqual(7);
});
