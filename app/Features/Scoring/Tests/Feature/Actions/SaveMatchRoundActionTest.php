<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Scoring\Actions\SaveRoundAction;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\RoundSide;
use App\Features\Scoring\Tests\Support\AuditLogReader;
use App\Features\Scoring\Tests\Support\FakeEventCatalog;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use Database\Factories\EventEntryFactory;
use Database\Factories\RoundFactory;
use Database\Factories\VenueFactory;
use Illuminate\Support\Facades\DB;
use Tests\Support\Thrown;

/**
 * @param  list<RoundSideData>  $sides
 */
function matchRound(
    int $sequence,
    array $sides,
    ?int $id = null,
    int $eventId = 7,
    ?CarbonImmutable $startsAt = null,
    ?CarbonImmutable $endsAt = null,
    ?int $venueId = null,
    ?string $dayNumber = null,
    RoundKind $kind = RoundKind::Informational,
    RoundFormat $format = RoundFormat::Match,
): SaveRoundData {
    return new SaveRoundData(
        id: $id,
        eventId: $eventId,
        name: 'Round '.$sequence,
        sequence: $sequence,
        kind: $kind,
        entryOrder: [],
        format: $format,
        venueId: $venueId,
        startsAt: $startsAt,
        endsAt: $endsAt,
        dayNumber: $dayNumber,
        sides: $sides,
    );
}

function entrySide(int $side, int $entryId): RoundSideData
{
    return new RoundSideData($side, $entryId);
}

function sourceSide(int $side, int $roundId, SideOutcome $outcome): RoundSideData
{
    return new RoundSideData($side, null, $roundId, $outcome);
}

function organizerActor(): ActorData
{
    return User::factory()->organizer()->create()->toActorData();
}

/**
 * @param  list<int>  $entryIds
 */
function matchEvent(int $eventId = 7, array $entryIds = [11, 12, 13, 14], ?FakeEventCatalog $catalog = null): void
{
    ScoringWorld::event($catalog ?? ScoringWorld::catalog(), $eventId, $entryIds);

    foreach ($entryIds as $entryId) {
        EventEntryFactory::new()->forEvent($eventId)->createOne(['id' => $entryId]);
    }
}

it('builds a four-round bracket where later rounds take the winners and losers of earlier ones', function (): void {
    matchEvent();
    $actor = organizerActor();
    $venue = VenueFactory::new()->createOne();
    $save = app(SaveRoundAction::class);
    $day1 = new CarbonImmutable('2027-03-23 00:00:00');

    $round1 = $save->execute($actor, matchRound(1, [entrySide(1, 11), entrySide(2, 12)], startsAt: $day1, endsAt: $day1->addHour(), venueId: $venue->id, dayNumber: '1'));
    $round2 = $save->execute($actor, matchRound(2, [entrySide(1, 13), entrySide(2, 14)], startsAt: $day1->addHours(2), venueId: $venue->id, dayNumber: '1'));
    $round3 = $save->execute($actor, matchRound(3, [sourceSide(1, $round1->id, SideOutcome::Winner), sourceSide(2, $round2->id, SideOutcome::Winner)], startsAt: $day1->addDays(4), dayNumber: '5'));
    $round4 = $save->execute($actor, matchRound(4, [sourceSide(1, $round1->id, SideOutcome::Loser), sourceSide(2, $round2->id, SideOutcome::Loser)], startsAt: $day1->addDays(4)->addHours(2), dayNumber: '5'));

    expect($round1->isMatch())->toBeTrue()
        ->and($round1->venueId)->toBe($venue->id)
        ->and($round1->dayNumber)->toBe('1.0')
        ->and($round1->sides)->toEqual([entrySide(1, 11), entrySide(2, 12)])
        ->and($round3->sides)->toEqual([sourceSide(1, $round1->id, SideOutcome::Winner), sourceSide(2, $round2->id, SideOutcome::Winner)])
        ->and($round4->dayNumber)->toBe('5.0')
        ->and(RoundSide::query()->count())->toBe(8);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(4)
        ->and($audit[2]['after'])->toMatchArray([
            'format' => 'match',
            'sides' => ['winner:'.$round1->id, 'winner:'.$round2->id],
            'day_number' => '5.0',
        ]);
});

it('replaces the sides of a match and audits the change once', function (): void {
    matchEvent();
    $actor = organizerActor();
    $save = app(SaveRoundAction::class);
    $round = $save->execute($actor, matchRound(1, [entrySide(1, 11), entrySide(2, 12)]));

    $save->execute($actor, matchRound(1, [entrySide(1, 11), entrySide(2, 13)], id: $round->id));

    $audit = AuditLogReader::all();

    expect(RoundSide::query()->orderBy('side')->pluck('event_entry_id')->all())->toBe([11, 13])
        ->and($audit)->toHaveCount(2)
        ->and($audit[1]['before'])->toEqual(['sides' => ['entry:11', 'entry:12']])
        ->and($audit[1]['after'])->toEqual(['sides' => ['entry:11', 'entry:13']]);
});

it('refuses a side that points at its own round, a later round or a round of another event', function (string $case): void {
    $catalog = ScoringWorld::catalog();
    matchEvent(catalog: $catalog);
    matchEvent(8, [21, 22], $catalog);
    $actor = organizerActor();
    $save = app(SaveRoundAction::class);
    $round1 = $save->execute($actor, matchRound(1, [entrySide(1, 11), entrySide(2, 12)]));
    $round2 = $save->execute($actor, matchRound(2, [entrySide(1, 13), entrySide(2, 14)]));
    $other = $save->execute($actor, matchRound(1, [entrySide(1, 21), entrySide(2, 22)], eventId: 8));

    $input = match ($case) {
        'its own round' => matchRound(2, [sourceSide(1, $round2->id, SideOutcome::Winner), entrySide(2, 11)], id: $round2->id),
        'a later round' => matchRound(1, [sourceSide(1, $round2->id, SideOutcome::Winner), entrySide(2, 12)], id: $round1->id),
        default => matchRound(3, [sourceSide(1, $other->id, SideOutcome::Winner), entrySide(2, 12)]),
    };

    $thrown = Thrown::by(fn (): mixed => $save->execute($actor, $input), InvalidRoundException::class);

    expect($thrown)->toBeInstanceOf(InvalidRoundException::class)
        ->and($thrown->getMessage())->toBe('A side can only take the winner or loser of an earlier round of the same event.');
})->with(['its own round', 'a later round', 'another event']);

it('refuses to move a source round to or past the round that takes its team, which would form a cycle', function (): void {
    matchEvent();
    $actor = organizerActor();
    $save = app(SaveRoundAction::class);
    $round1 = $save->execute($actor, matchRound(1, [entrySide(1, 11), entrySide(2, 12)]));
    $save->execute($actor, matchRound(2, [sourceSide(1, $round1->id, SideOutcome::Winner), entrySide(2, 13)]));

    $thrown = Thrown::by(fn (): mixed => $save->execute($actor, matchRound(3, [entrySide(1, 11), entrySide(2, 12)], id: $round1->id)), InvalidRoundException::class);

    expect($thrown)->toBeInstanceOf(InvalidRoundException::class)
        ->and($thrown->getMessage())->toContain('must keep a lower sequence');
});

it('refuses a match with a bad pair of sides', function (Closure $input, string $message): void {
    $catalog = ScoringWorld::catalog();
    matchEvent(catalog: $catalog);
    matchEvent(8, [21], $catalog);

    $data = $input();
    $round = $data instanceof SaveRoundData ? $data : throw new LogicException('The dataset gives no round input.');

    $thrown = Thrown::by(fn (): mixed => app(SaveRoundAction::class)->execute(organizerActor(), $round), InvalidRoundException::class);

    expect($thrown)->toBeInstanceOf(InvalidRoundException::class)
        ->and($thrown->getMessage())->toBe($message)
        ->and(RoundSide::query()->count())->toBe(0);
})->with([
    'the same entry on both sides' => [fn (): SaveRoundData => matchRound(1, [entrySide(1, 11), entrySide(2, 11)]), 'The same team or source cannot play on both sides of a match.'],
    'an entry of another event' => [fn (): SaveRoundData => matchRound(1, [entrySide(1, 11), entrySide(2, 21)]), 'Entry 21 does not belong to this event.'],
    'a single side' => [fn (): SaveRoundData => matchRound(1, [entrySide(1, 11)]), 'A match needs side 1 and side 2.'],
    'a judged match' => [fn (): SaveRoundData => matchRound(1, [entrySide(1, 11), entrySide(2, 12)], kind: RoundKind::Judged), 'A judged round ranks its entries, so it cannot be a match.'],
    'sides on a ranked round' => [fn (): SaveRoundData => matchRound(1, [entrySide(1, 11), entrySide(2, 12)], format: RoundFormat::Ranked), 'Only a match has sides.'],
]);

it('refuses overlapping rounds of one event at one venue and allows them at another venue', function (): void {
    matchEvent();
    $actor = organizerActor();
    $save = app(SaveRoundAction::class);
    $court = VenueFactory::new()->createOne();
    $field = VenueFactory::new()->createOne();
    $start = new CarbonImmutable('2027-03-23 00:00:00');
    $save->execute($actor, matchRound(1, [entrySide(1, 11), entrySide(2, 12)], startsAt: $start, endsAt: $start->addHour(), venueId: $court->id));

    $thrown = Thrown::by(fn (): mixed => $save->execute($actor, matchRound(2, [entrySide(1, 13), entrySide(2, 14)], startsAt: $start->addMinutes(30), venueId: $court->id)), InvalidRoundException::class);
    $elsewhere = $save->execute($actor, matchRound(2, [entrySide(1, 13), entrySide(2, 14)], startsAt: $start->addMinutes(30), venueId: $field->id));
    $after = $save->execute($actor, matchRound(3, [entrySide(1, 11), entrySide(2, 13)], startsAt: $start->addHour(), venueId: $court->id));

    expect($thrown)->toBeInstanceOf(InvalidRoundException::class)
        ->and($thrown->getMessage())->toBe('Another round of this event is at the same venue at that time.')
        ->and($elsewhere->venueId)->toBe($field->id)
        ->and($after->sequence)->toBe(3);
});

it('refuses an end time without a start time', function (): void {
    matchEvent();

    $thrown = Thrown::by(fn (): mixed => app(SaveRoundAction::class)->execute(
        organizerActor(),
        matchRound(1, [entrySide(1, 11), entrySide(2, 12)], endsAt: new CarbonImmutable('2027-03-23 01:00:00')),
    ), InvalidRoundException::class);

    expect($thrown->getMessage())->toBe('Set the start time before the end time.');
});

it('keeps the sides and format of a match once it has a result', function (): void {
    matchEvent();
    $actor = organizerActor();
    $save = app(SaveRoundAction::class);
    $round = $save->execute($actor, matchRound(1, [entrySide(1, 11), entrySide(2, 12)]));
    ScoringWorld::resultVersion(7, $round->id);

    $sides = Thrown::by(fn (): mixed => $save->execute($actor, matchRound(1, [entrySide(1, 11), entrySide(2, 13)], id: $round->id)), InvalidRoundException::class);
    $format = Thrown::by(fn (): mixed => $save->execute($actor, matchRound(1, [], id: $round->id, format: RoundFormat::Ranked)), InvalidRoundException::class);
    $moved = $save->execute($actor, matchRound(1, [entrySide(1, 11), entrySide(2, 12)], id: $round->id, startsAt: new CarbonImmutable('2027-03-24 00:00:00')));

    expect($sides->getMessage())->toBe('The sides of a match cannot change once the match has a result.')
        ->and($format->getMessage())->toBe('The format of a round cannot change once the round has a result.')
        ->and($moved->startsAt?->toDateTimeString())->toBe('2027-03-24 00:00:00');
});

it('reads a round named after its sequence when the form leaves the name blank', function (): void {
    $input = SaveRoundData::fromForm([
        'event_id' => '7',
        'name' => '',
        'sequence' => '3',
        'kind' => 'informational',
        'format' => 'match',
        'side_1' => 'winner:5',
        'side_2' => 'entry:12',
        'starts_at' => '2027-03-23 08:00:00',
        'day_number' => '1',
    ]);

    expect($input->name)->toBe('Round 3')
        ->and($input->sides)->toEqual([sourceSide(1, 5, SideOutcome::Winner), entrySide(2, 12)])
        ->and($input->startsAt?->toDateTimeString())->toBe('2027-03-23 08:00:00');
});

it('refuses a side choice it cannot read', function (string $choice): void {
    $thrown = Thrown::by(fn (): mixed => SaveRoundData::fromForm(['event_id' => '7', 'sequence' => '1', 'kind' => 'informational', 'format' => 'match', 'side_1' => $choice]), InvalidRoundException::class);

    expect($thrown)->toBeInstanceOf(InvalidRoundException::class);
})->with(['champion:5', 'entry:abc', 'winner:0', 'entry']);

it('leaves an existing ranked round unchanged when it is saved again without a schedule', function (): void {
    matchEvent();
    $round = RoundFactory::new()->forEvent(7)->inSequence(1)->createOne(['name' => 'Round 1']);

    app(SaveRoundAction::class)->execute(organizerActor(), matchRound(1, [], id: $round->id, format: RoundFormat::Ranked));

    expect(AuditLogReader::all())->toBe([]);
});

it('stores a start given in Manila time as the same moment in UTC', function (): void {
    matchEvent();
    $manila = new CarbonImmutable('2027-03-23 08:00:00', 'Asia/Manila');

    $round = app(SaveRoundAction::class)->execute(organizerActor(), matchRound(1, [entrySide(1, 11), entrySide(2, 12)], startsAt: $manila, endsAt: $manila->addHour()));

    expect($round->startsAt?->utc()->toDateTimeString())->toBe('2027-03-23 00:00:00')
        ->and(DB::table('rounds')->where('id', $round->id)->value('starts_at'))->toBe('2027-03-23 00:00:00')
        ->and(DB::table('rounds')->where('id', $round->id)->value('ends_at'))->toBe('2027-03-23 01:00:00');
});
