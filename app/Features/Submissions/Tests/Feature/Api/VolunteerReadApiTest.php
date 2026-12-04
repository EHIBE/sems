<?php

declare(strict_types=1);

use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Submissions\Tests\Support\Api;
use App\Features\Submissions\Tests\Support\FakeRejectionReasons;
use App\Features\Submissions\Tests\Support\Json;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\RecordingRoundCatalog;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\PointsTableRowFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Database\Factories\UserFactory;
use Database\Factories\VenueFactory;
use Illuminate\Support\Facades\DB;

function historyUrl(string $query = ''): string
{
    return route('api.volunteer.results.index', [], false).$query;
}

function eventDetailUrl(int $eventId): string
{
    return route('api.volunteer.events.show', ['event' => $eventId], false);
}

beforeEach(function (): void {
    SubmissionsWorld::freezeClock('2026-12-14 06:00:00');
});

it('lists the history of the volunteer with the result version resource and the paging meta', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $rejected = ResultVersionFactory::new()
        ->forEvent($event->eventId)
        ->numbered(1)
        ->byUser($volunteer->userId)
        ->rejected()
        ->withRemarks('First try')
        ->withPhotosExpected(1)
        ->submittedAt(CarbonImmutable::parse('2026-12-14 05:30:00', 'UTC'))
        ->state(['updated_at' => '2026-12-14 05:40:00'])
        ->withEntries([['event_entry_id' => $event->entryIds[0], 'rank' => 1, 'raw_score' => '71.500'], ['event_entry_id' => $event->entryIds[1], 'rank' => 2]])
        ->createOne();
    app()->instance(RejectionReasons::class, new FakeRejectionReasons([$rejected->id => 'Ranks 2 and 3 are swapped versus the sheet photo']));

    Api::get(historyUrl(), $volunteer->token)
        ->assertOk()
        ->assertExactJson([
            'data' => [[
                'id' => $rejected->id,
                'event_id' => $event->eventId,
                'version_number' => 1,
                'round_id' => null,
                'state' => 'rejected',
                'corrected' => false,
                'entries' => [
                    ['event_entry_id' => $event->entryIds[0], 'status' => 'competing', 'rank' => 1, 'raw_score' => 71.5, 'period_scores' => null],
                    ['event_entry_id' => $event->entryIds[1], 'status' => 'competing', 'rank' => 2, 'raw_score' => null, 'period_scores' => null],
                ],
                'remarks' => 'First try',
                'photos_expected' => 1,
                'photos_pending' => true,
                'submitted_at' => '2026-12-14T13:30:00+08:00',
                'rejection_reason' => 'Ranks 2 and 3 are swapped versus the sheet photo',
            ]],
            'meta' => ['next_cursor' => null, 'latest' => '2026-12-14T13:40:00+08:00'],
        ]);
});

it('lists only the results of the token holder', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = Api::volunteer($event->eventId);
    $dan = Api::volunteer($event->eventId);
    $mine = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser($vic->userId)->rejected()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->byUser($dan->userId)->submitted()->createOne();

    $response = Api::get(historyUrl(), $vic->token)->assertOk();

    expect($response->json('data.*.id'))->toBe([$mine->id]);
});

it('returns an empty list for a volunteer without results', function (): void {
    $volunteer = Api::volunteer();

    Api::get(historyUrl(), $volunteer->token)->assertOk()->assertExactJson(['data' => [], 'meta' => ['next_cursor' => null, 'latest' => null]]);
});

it('pages the history with a cursor of 25 by default and 100 at most', function (): void {
    $event = SubmissionsWorld::event(entries: 1);
    $volunteer = Api::volunteer($event->eventId);

    foreach (range(1, 27) as $number) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->byUser($volunteer->userId)->withClientUuid(null)->superseded()->createOne();
    }

    $first = Api::get(historyUrl(), $volunteer->token)->assertOk();
    $second = Api::get(historyUrl('?cursor='.urlencode((string) Json::string($first, 'meta.next_cursor'))), $volunteer->token)->assertOk();

    expect($first->json('data'))->toHaveCount(25)
        ->and($first->json('meta.next_cursor'))->not->toBeNull()
        ->and($second->json('data'))->toHaveCount(2)
        ->and($second->json('meta.next_cursor'))->toBeNull();
    expect(Api::get(historyUrl('?limit=5'), $volunteer->token)->json('data'))->toHaveCount(5);
});

it('answers 422 for a limit outside 1 to 100 and for a since that is not a date', function (string $query, string $field): void {
    $volunteer = Api::volunteer();

    Api::get(historyUrl($query), $volunteer->token)
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors([$field]);
})->with([
    'zero' => ['?limit=0', 'limit'],
    'above the maximum' => ['?limit=101', 'limit'],
    'text' => ['?limit=many', 'limit'],
    'since not a date' => ['?since=never', 'since'],
]);

it('returns the changes after a moment, oldest first, for a client that reconnects', function (): void {
    $event = SubmissionsWorld::event(entries: 1);
    $volunteer = Api::volunteer($event->eventId);

    foreach ([1 => '2026-12-14 05:00:00', 2 => '2026-12-14 05:10:00', 3 => '2026-12-14 05:20:00'] as $number => $changedAt) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->byUser($volunteer->userId)->withClientUuid(null)->superseded()->state(['updated_at' => $changedAt])->createOne();
    }

    $response = Api::get(historyUrl('?since='.urlencode('2026-12-14T13:10:00+08:00')), $volunteer->token)->assertOk();

    expect($response->json('data.*.version_number'))->toBe([2, 3]);
    expect($response->json('meta.latest'))->toBe('2026-12-14T13:20:00+08:00');
});

it('reads the history with a fixed number of queries', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    $volunteer = Api::volunteer($event->eventId);

    foreach (range(1, 12) as $number) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->byUser($volunteer->userId)->withClientUuid(null)->superseded()->withRankedEntries(...$event->entryIds)->createOne();
    }

    Api::get(historyUrl(), $volunteer->token)->assertOk();
    $queries = QueryCounter::during(fn () => Api::get(historyUrl(), $volunteer->token)->assertOk());

    expect($queries)->toBeLessThanOrEqual(12);
});

it('answers 401 for a guest and 403 for a staff account on the history', function (): void {
    Api::get(historyUrl())->assertUnauthorized()->assertJsonPath('type', 'https://sems.example/problems/unauthenticated');
    Api::get(historyUrl(), Api::staffToken(Role::Tabulator))->assertForbidden();
});

it('limits reads per token with a rate limit problem', function (): void {
    config(['sems.rate_limits.read_per_minute' => 2]);
    $volunteer = Api::volunteer();

    Api::get(historyUrl(), $volunteer->token)->assertOk();
    Api::get(historyUrl(), $volunteer->token)->assertOk();
    Api::get(historyUrl(), $volunteer->token)
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('type', 'https://sems.example/problems/rate-limited');
});

it('shows the event with sessions, entries, the points table and the latest version of each scope', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    DB::table('events')->where('id', $event->eventId)->update(['category_id' => $category->id, 'name' => 'Basketball']);
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $session = EventSessionFactory::new()->forEvent($event->eventId)->atVenue($venue->id)->startingAt('2026-12-14 06:00:00', '2026-12-14 08:00:00')->createOne();
    PointsTableRowFactory::new()->forEvent($event->eventId)->ranked(1, '10.0')->createOne();
    PointsTableRowFactory::new()->forEvent($event->eventId)->ranked(2, '7.5')->createOne();
    $rejected = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser($volunteer->userId)->rejected()->createOne();
    app()->instance(RejectionReasons::class, new FakeRejectionReasons([$rejected->id => 'Wrong team on rank 1']));

    $response = Api::get(eventDetailUrl($event->eventId), $volunteer->token)->assertOk();

    expect(Json::keys($response))->toBe(['id', 'name', 'category', 'rehearsal', 'sessions', 'entries', 'points_table', 'rounds', 'latest', 'whole_event', 'periods', 'side_labels']);
    expect($response->json('id'))->toBe($event->eventId)
        ->and($response->json('name'))->toBe('Basketball')
        ->and($response->json('category'))->toBe('Sports')
        ->and($response->json('sessions'))->toBe([['id' => $session->id, 'starts_at' => '2026-12-14T14:00:00+08:00', 'ends_at' => '2026-12-14T16:00:00+08:00', 'venue' => 'Covered Area 1']])
        ->and($response->json('points_table'))->toBe([['rank' => 1, 'points' => 10], ['rank' => 2, 'points' => 7.5]])
        ->and($response->json('latest'))->toBe([['round_id' => null, 'version_number' => 1, 'state' => 'rejected', 'rejection_reason' => 'Wrong team on rank 1']]);
    expect(Json::keys($response, 'entries.0'))->toBe(['id', 'team_code', 'team_name', 'squad_name', 'label']);
    expect(Json::strings($response, 'entries.*.team_code'))->toBe(['BC', 'CEAT']);
});

it('shows an empty latest list for an event without results', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    Api::get(eventDetailUrl($event->eventId), $volunteer->token)->assertOk()->assertJsonPath('latest', []);
});

it('lists the assigned rounds and the judged rounds of the event in sequence order with the fields the app needs to enter a round result', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $final = RoundFactory::new()->forEvent($event->eventId)->inSequence(3)->judged()->createOne(['name' => 'Final']);
    $first = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->informational()->createOne(['name' => 'Elimination']);
    $second = RoundFactory::new()->forEvent($event->eventId)->inSequence(2)->informational()->createOne(['name' => 'Semifinal']);
    SubmissionsWorld::assign($event->eventId, $volunteer->userId, roundId: $first->id);
    SubmissionsWorld::assign($event->eventId, $volunteer->userId, roundId: $second->id);

    $response = Api::get(eventDetailUrl($event->eventId), $volunteer->token)->assertOk();

    expect($response->json('rounds'))->toBe([
        ['id' => $first->id, 'name' => 'Elimination', 'sequence' => 1, 'kind' => 'informational', 'format' => 'ranked', 'starts_at' => null, 'ends_at' => null, 'day' => null, 'venue' => null, 'is_deciding_match' => false, 'sides' => []],
        ['id' => $second->id, 'name' => 'Semifinal', 'sequence' => 2, 'kind' => 'informational', 'format' => 'ranked', 'starts_at' => null, 'ends_at' => null, 'day' => null, 'venue' => null, 'is_deciding_match' => false, 'sides' => []],
        ['id' => $final->id, 'name' => 'Final', 'sequence' => 3, 'kind' => 'judged', 'format' => 'ranked', 'starts_at' => null, 'ends_at' => null, 'day' => null, 'venue' => null, 'is_deciding_match' => false, 'sides' => []],
    ]);
    expect(Json::keys($response, 'rounds.0'))->toBe(['id', 'name', 'sequence', 'kind', 'format', 'starts_at', 'ends_at', 'day', 'venue', 'is_deciding_match', 'sides']);
});

it('hides a round of the event that is not assigned to the volunteer', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->informational()->createOne(['name' => 'Elimination']);

    $response = Api::get(eventDetailUrl($event->eventId), $volunteer->token)->assertOk();

    expect($response->json('rounds'))->toBe([])
        ->and($response->json('whole_event'))->toBeTrue();
});

it('shows a match round with its schedule and resolved sides to the volunteer assigned only to it', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    [$home, $away] = $event->entryIds;
    $volunteer = Api::volunteer();
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $round = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->match()
        ->scheduled(new CarbonImmutable('2026-12-14 00:00:00'), new CarbonImmutable('2026-12-14 01:00:00'), '1', $venue->id)->createOne(['name' => 'Round 1']);
    RoundSideFactory::new()->forRound($round->id, 1)->entry($home)->create();
    RoundSideFactory::new()->forRound($round->id, 2)->entry($away)->create();
    SubmissionsWorld::assign($event->eventId, $volunteer->userId, roundId: $round->id);

    $response = Api::get(eventDetailUrl($event->eventId), $volunteer->token)->assertOk();

    expect($response->json('whole_event'))->toBeFalse()
        ->and($response->json('rounds.0.format'))->toBe('match')
        ->and($response->json('rounds.0.starts_at'))->toBe('2026-12-14T08:00:00+08:00')
        ->and($response->json('rounds.0.day'))->toBe('1.0')
        ->and($response->json('rounds.0.venue'))->toBe('Covered Area 1')
        ->and($response->json('rounds.0.sides.*.entry_id'))->toBe([$home, $away]);
});

it('shows no rounds for an event that has none', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    Api::get(eventDetailUrl($event->eventId), $volunteer->token)->assertOk()->assertJsonPath('rounds', []);
});

it('never shows a round of another event, not even one the volunteer is assigned to', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    SubmissionsWorld::assign($other->eventId, $volunteer->userId);
    $mine = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->createOne(['name' => 'Elimination']);
    $theirs = RoundFactory::new()->forEvent($other->eventId)->inSequence(1)->createOne(['name' => 'Secret round']);
    SubmissionsWorld::assign($event->eventId, $volunteer->userId, roundId: $mine->id);
    SubmissionsWorld::assign($other->eventId, $volunteer->userId, roundId: $theirs->id);

    $first = Api::get(eventDetailUrl($event->eventId), $volunteer->token)->assertOk();
    $second = Api::get(eventDetailUrl($other->eventId), $volunteer->token)->assertOk();

    expect(Json::strings($first, 'rounds.*.name'))->toBe(['Elimination'])
        ->and(Json::strings($second, 'rounds.*.name'))->toBe(['Secret round'])
        ->and($first->json('rounds.0.id'))->toBe($mine->id)
        ->and($second->json('rounds.0.id'))->toBe($theirs->id);
    expect(str_contains((string) $first->getContent(), 'Secret round'))->toBeFalse();
});

it('does not read or reveal any round for an event the volunteer is not assigned to', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $stranger = Api::volunteer();
    RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->createOne(['name' => 'Elimination']);
    $catalog = new RecordingRoundCatalog(resolve(RoundCatalog::class));
    app()->instance(RoundCatalog::class, $catalog);

    $response = Api::get(eventDetailUrl($event->eventId), $stranger->token)->assertNotFound();

    expect($catalog->askedForEvents)->toBe([]);
    expect(str_contains((string) $response->getContent(), 'Elimination'))->toBeFalse();
});

it('asks the round catalog once, for the event that was requested', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $catalog = new RecordingRoundCatalog(resolve(RoundCatalog::class));
    app()->instance(RoundCatalog::class, $catalog);

    Api::get(eventDetailUrl($event->eventId), $volunteer->token)->assertOk();

    expect($catalog->askedForEvents)->toBe([$event->eventId]);
});

it('flags an event of a rehearsal edition and not one of a real edition', function (): void {
    $real = SubmissionsWorld::event(entries: 2);
    $rehearsal = SubmissionsWorld::event(SubmissionsWorld::rehearsalEdition(), entries: 2);
    $volunteer = Api::volunteer($real->eventId);
    SubmissionsWorld::assign($rehearsal->eventId, $volunteer->userId);

    Api::get(eventDetailUrl($real->eventId), $volunteer->token)->assertOk()->assertJsonPath('rehearsal', false);
    Api::get(eventDetailUrl($rehearsal->eventId), $volunteer->token)->assertOk()->assertJsonPath('rehearsal', true);
});

it('answers 404 for an event the volunteer is not assigned to and for one that does not exist', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $stranger = Api::volunteer();

    Api::get(eventDetailUrl($event->eventId), $stranger->token)->assertNotFound()->assertJsonPath('type', 'https://sems.example/problems/not-found');
    Api::get(eventDetailUrl(987654), $stranger->token)->assertNotFound();
    Api::get('/api/v1/volunteer/events/abc', $stranger->token)->assertNotFound();
});

it('answers 401 and 403 on the event detail', function (): void {
    $event = SubmissionsWorld::event(entries: 2);

    Api::get(eventDetailUrl($event->eventId))->assertUnauthorized();
    Api::get(eventDetailUrl($event->eventId), Api::staffToken(Role::Organizer))->assertForbidden();
    Api::get(eventDetailUrl($event->eventId), Api::tokenWithAbilities('judge:event:'.$event->eventId))->assertForbidden();
});

it('blocks a volunteer who still has to change the password from the reads', function (): void {
    $user = UserFactory::new()->volunteer()->mustChangePassword()->createOne();

    Api::get(historyUrl(), $user->createToken('t', ['volunteer'])->plainTextToken)->assertForbidden()->assertJsonPath('detail', 'password-change-required');
});

it('gives the period settings, the deciding match and the entry label of each side', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    DB::table('events')->where('id', $event->eventId)->update(['period_count' => 3, 'final_period_count' => 5, 'period_label' => 'Set', 'extra_period_label' => 'Golden set']);
    DB::table('event_entries')->where('id', $event->entryIds[0])->update(['label' => 'Board 1']);
    $volunteer = Api::volunteer($event->eventId);
    $match = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->match()->inBracket(BracketSide::Winners, 1, 1)->createOne(['name' => 'Semifinal']);
    $grandFinal = RoundFactory::new()->forEvent($event->eventId)->inSequence(2)->match()->inBracket(BracketSide::GrandFinal, 1, 1)->createOne(['name' => 'Grand Final']);

    foreach ([$match, $grandFinal] as $round) {
        RoundSideFactory::new()->forRound($round->id, 1)->entry($event->entryIds[0])->create();
        RoundSideFactory::new()->forRound($round->id, 2)->entry($event->entryIds[1])->create();
        SubmissionsWorld::assign($event->eventId, $volunteer->userId, roundId: $round->id);
    }

    $response = Api::get(eventDetailUrl($event->eventId), $volunteer->token)->assertOk();
    $code = DB::table('teams')->join('event_entries', 'event_entries.team_id', '=', 'teams.id')->where('event_entries.id', $event->entryIds[0])->value('teams.code');

    expect($response->json('periods'))->toBe(['label' => 'Set', 'count' => 3, 'final_count' => 5, 'extra_label' => 'Golden set', 'winner_rule' => 'most_periods_won'])
        ->and($response->json('rounds.*.is_deciding_match'))->toBe([false, true])
        ->and($response->json('rounds.0.sides.0.label'))->toBe((is_string($code) ? $code : '').' (Board 1)');
});
