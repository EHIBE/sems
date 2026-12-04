<?php

declare(strict_types=1);

use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\DTOs\AssignedRoundData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Submissions\Actions\ListVolunteerResultsAction;
use App\Features\Submissions\Actions\ShowVolunteerEventAction;
use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Submissions\DTOs\VolunteerEventDetailData;
use App\Features\Submissions\DTOs\VolunteerLatestData;
use App\Features\Submissions\DTOs\VolunteerResultData;
use App\Features\Submissions\DTOs\VolunteerResultsPageData;
use App\Features\Submissions\DTOs\VolunteerResultsQueryData;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\FakeRejectionReasons;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\RecordingRoundCatalog;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Illuminate\Support\Facades\DB;
use Tests\Support\Thrown;

/**
 * @return list<int>
 */
function volunteerHistoryIds(VolunteerResultsPageData $page): array
{
    return array_values(array_map(fn (VolunteerResultData $result): int => $result->version->id, $page->items));
}

function volunteerHistory(ActorData $volunteer, ?VolunteerResultsQueryData $query = null): VolunteerResultsPageData
{
    return app(ListVolunteerResultsAction::class)->execute($volunteer, $query ?? new VolunteerResultsQueryData);
}

it("lists the versions the volunteer created and no one else's", function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $dan = SubmissionsWorld::volunteer($event->eventId);
    $mine = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser((int) $vic->id)->rejected()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->byUser((int) $dan->id)->submitted()->createOne();

    expect(volunteerHistoryIds(volunteerHistory($vic)))->toBe([$mine->id]);
});

it('shows the version COA corrected, but only in a scope the volunteer submitted to', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $tabulator = SubmissionsWorld::user(Role::Tabulator);
    $original = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser((int) $vic->id)->superseded()->createOne();
    $corrected = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->byUser((int) $tabulator->id)->approved()->corrected()->createOne();
    ResultVersionFactory::new()->forEvent($other->eventId)->numbered(1)->byUser((int) $tabulator->id)->approved()->corrected()->createOne();

    $ids = volunteerHistoryIds(volunteerHistory($vic));

    expect($ids)->toContain($original->id)->toContain($corrected->id)
        ->and($ids)->toHaveCount(2);
});

it('shows the approved revision of a reopen but never the reopened copy or a discarded one', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $tabulator = SubmissionsWorld::user(Role::Tabulator);
    $original = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser((int) $vic->id)->superseded()->createOne();
    $revision = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->byUser((int) $tabulator->id)->approved()->state(['reopened_from_id' => $original->id])->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(3)->byUser((int) $tabulator->id)->reopened($revision->id)->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(4)->byUser((int) $tabulator->id)->discarded()->state(['reopened_from_id' => $revision->id])->createOne();

    $ids = volunteerHistoryIds(volunteerHistory($vic));

    expect($ids)->toContain($original->id)->toContain($revision->id)
        ->and($ids)->toHaveCount(2);
});

it('does not show a correction made before the volunteer submitted', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $tabulator = SubmissionsWorld::user(Role::Tabulator);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser((int) $tabulator->id)->approved()->corrected()->createOne();
    $mine = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->byUser((int) $vic->id)->submitted()->createOne();

    expect(volunteerHistoryIds(volunteerHistory($vic)))->toBe([$mine->id]);
});

it('orders the history by the last change, newest first, and pages with a cursor', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $ids = [];

    foreach (range(1, 5) as $number) {
        $ids[$number] = ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->byUser((int) $vic->id)->superseded()->state(['updated_at' => CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')->addMinutes($number)])->createOne()->id;
    }

    $first = volunteerHistory($vic, new VolunteerResultsQueryData(limit: 2));
    $second = volunteerHistory($vic, new VolunteerResultsQueryData(limit: 2, cursor: $first->nextCursor));
    $third = volunteerHistory($vic, new VolunteerResultsQueryData(limit: 2, cursor: $second->nextCursor));

    expect(volunteerHistoryIds($first))->toBe([$ids[5], $ids[4]]);
    expect(volunteerHistoryIds($second))->toBe([$ids[3], $ids[2]]);
    expect(volunteerHistoryIds($third))->toBe([$ids[1]]);
    expect($third->nextCursor)->toBeNull();
    expect($first->latestChangeAt?->toIso8601String())->toBe('2026-12-14T06:05:00+00:00');
});

it('returns the changes since a moment oldest first', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $ids = [];

    foreach (range(1, 4) as $number) {
        $ids[$number] = ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->byUser((int) $vic->id)->superseded()->state(['updated_at' => CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')->addMinutes($number)])->createOne()->id;
    }

    $page = volunteerHistory($vic, new VolunteerResultsQueryData(since: CarbonImmutable::parse('2026-12-14 06:03:00', 'UTC')));

    expect(volunteerHistoryIds($page))->toBe([$ids[3], $ids[4]]);
    expect($page->latestChangeAt?->toIso8601String())->toBe('2026-12-14T06:04:00+00:00');
});

it('caps a page at 100 whatever limit is asked', function (): void {
    $event = SubmissionsWorld::event(entries: 1);
    $vic = SubmissionsWorld::volunteer($event->eventId);

    foreach (range(1, 101) as $number) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->byUser((int) $vic->id)->withClientUuid(null)->superseded()->createOne();
    }

    $page = volunteerHistory($vic, new VolunteerResultsQueryData(limit: 100000));

    expect($page->items)->toHaveCount(100)
        ->and($page->nextCursor)->not->toBeNull();
});

it('ignores a cursor that is not valid and starts at the first page', function (): void {
    $event = SubmissionsWorld::event(entries: 1);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $mine = ResultVersionFactory::new()->forEvent($event->eventId)->byUser((int) $vic->id)->createOne();

    expect(volunteerHistoryIds(volunteerHistory($vic, new VolunteerResultsQueryData(cursor: 'not-a-cursor'))))->toBe([$mine->id]);
});

it('adds the COA reason to a rejected version and to no other', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $rejected = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser((int) $vic->id)->rejected()->createOne();
    $submitted = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->byUser((int) $vic->id)->submitted()->createOne();
    app()->instance(RejectionReasons::class, new FakeRejectionReasons([$rejected->id => 'Ranks 2 and 3 are swapped versus the sheet photo', $submitted->id => 'must not show']));

    $page = volunteerHistory($vic);
    $reasons = [];

    foreach ($page->items as $result) {
        $reasons[$result->version->id] = $result->rejectionReason;
    }

    expect($reasons)->toBe([$submitted->id => null, $rejected->id => 'Ranks 2 and 3 are swapped versus the sheet photo']);
});

it('reads a page of history with a fixed number of queries', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    $vic = SubmissionsWorld::volunteer($event->eventId);

    foreach (range(1, 10) as $number) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->byUser((int) $vic->id)->withClientUuid(null)->superseded()->withRankedEntries(...$event->entryIds)->createOne();
    }

    $queries = QueryCounter::during(fn (): VolunteerResultsPageData => volunteerHistory($vic));

    expect($queries)->toBeLessThanOrEqual(3);
});

it('refuses every actor except a volunteer to read the history and audits it', function (Role $role): void {
    $actor = SubmissionsWorld::user($role);

    Thrown::by(fn (): VolunteerResultsPageData => volunteerHistory($actor), ForbiddenException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.view_own_results');
})->with([Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication]);

it('shows the latest version of each scope of an event to an assigned volunteer', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $dan = SubmissionsWorld::volunteer($event->eventId);
    SubmissionsWorld::assign($event->eventId, (int) $vic->id, roundId: $roundId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser((int) $vic->id)->rejected()->createOne();
    $newest = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->byUser((int) $dan->id)->underReview()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->numbered(1)->byUser((int) $vic->id)->approved()->createOne();

    $detail = app(ShowVolunteerEventAction::class)->execute($vic, $event->eventId);

    expect($detail)->toBeInstanceOf(VolunteerEventDetailData::class);
    expect($detail->event->event->id)->toBe($event->eventId);
    expect(array_map(fn (VolunteerLatestData $latest): array => [$latest->roundId, $latest->versionNumber, $latest->state->value], $detail->latest))
        ->toBe([[null, $newest->version_number, 'under_review'], [$roundId, 1, 'approved']]);
});

it('hands the rounds of the event over in sequence order and never those of another event', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $late = RoundFactory::new()->forEvent($event->eventId)->inSequence(2)->judged()->createOne();
    $early = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->informational()->createOne();
    RoundFactory::new()->forEvent($other->eventId)->inSequence(1)->createOne();
    SubmissionsWorld::assign($event->eventId, (int) $vic->id, roundId: $early->id);

    $detail = app(ShowVolunteerEventAction::class)->execute($vic, $event->eventId);

    expect(array_map(fn (RoundData $round): array => [$round->id, $round->eventId, $round->sequence, $round->kind->value], $detail->rounds))
        ->toBe([[$early->id, $event->eventId, 1, 'informational'], [$late->id, $event->eventId, 2, 'judged']]);
});

it('hands over no rounds for an event without any', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);

    expect(app(ShowVolunteerEventAction::class)->execute($vic, $event->eventId)->rounds)->toBe([]);
});

it('hides a grand final reset that is not needed from the event page and the home list', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    [$a, $b] = $event->entryIds;
    $grandFinal = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->inBracket(BracketSide::GrandFinal, 1, 1)->createOne(['name' => 'Grand Final']);
    RoundSideFactory::new()->forRound($grandFinal->id, 1)->entry($a)->create();
    RoundSideFactory::new()->forRound($grandFinal->id, 2)->entry($b)->create();
    $reset = RoundFactory::new()->forEvent($event->eventId)->inSequence(2)->inBracket(BracketSide::GrandFinal, 2, 1, isConditional: true)->createOne(['name' => 'Grand Final Reset']);
    RoundSideFactory::new()->forRound($reset->id, 1)->source($grandFinal->id, SideOutcome::Winner)->create();
    RoundSideFactory::new()->forRound($reset->id, 2)->source($grandFinal->id, SideOutcome::Loser)->create();
    $vic = SubmissionsWorld::volunteer();
    SubmissionsWorld::assign($event->eventId, (int) $vic->id, roundId: $grandFinal->id);
    SubmissionsWorld::assign($event->eventId, (int) $vic->id, roundId: $reset->id);
    $eventPage = static fn (): array => array_map(static fn (RoundData $round): int => $round->id, app(ShowVolunteerEventAction::class)->execute($vic, $event->eventId)->rounds);
    $homeList = static fn (): array => array_map(static fn (AssignedRoundData $round): int => $round->id, app(EventsForVolunteer::class)->assignments((int) $vic->id)[0]->rounds ?? []);

    expect($eventPage())->toBe([$grandFinal->id, $reset->id])
        ->and($homeList())->toBe([$grandFinal->id, $reset->id]);

    $official = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($grandFinal->id)->numbered(1)->approved()->createOne();
    DB::table('result_entries')->insert([
        ['result_version_id' => $official->id, 'event_entry_id' => $a, 'status' => 'competing', 'rank' => 1, 'created_at' => now()],
        ['result_version_id' => $official->id, 'event_entry_id' => $b, 'status' => 'competing', 'rank' => 2, 'created_at' => now()],
    ]);
    DB::table('rounds')->where('id', $grandFinal->id)->update(['official_version_id' => $official->id]);

    expect($eventPage())->toBe([$grandFinal->id])
        ->and($homeList())->toBe([$grandFinal->id]);
});

it('reads no round when the volunteer is not assigned to the event', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $stranger = SubmissionsWorld::volunteer();
    RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->createOne();
    $catalog = new RecordingRoundCatalog(resolve(RoundCatalog::class));
    app()->instance(RoundCatalog::class, $catalog);

    Thrown::by(fn (): VolunteerEventDetailData => app(ShowVolunteerEventAction::class)->execute($stranger, $event->eventId), NotFoundException::class);

    expect($catalog->askedForEvents)->toBe([]);
});

it('hides a reopened copy from the volunteer and keeps showing the approved version', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $approved = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser((int) $vic->id)->approved()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->reopened($approved->id)->createOne();

    $detail = app(ShowVolunteerEventAction::class)->execute($vic, $event->eventId);

    expect($detail->latest)->toHaveCount(1)
        ->and($detail->latest[0]->versionNumber)->toBe(1)
        ->and($detail->latest[0]->state->value)->toBe('approved');
});

it('adds the rejection reason to the latest version when it was rejected', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $rejected = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser((int) $vic->id)->rejected()->createOne();
    app()->instance(RejectionReasons::class, new FakeRejectionReasons([$rejected->id => 'Wrong team on rank 1']));

    $detail = app(ShowVolunteerEventAction::class)->execute($vic, $event->eventId);

    expect($detail->latest[0]->rejectionReason)->toBe('Wrong team on rank 1');
});

it("answers 404 and audits when the event is not one of the volunteer's", function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $stranger = SubmissionsWorld::volunteer();

    Thrown::by(fn () => app(ShowVolunteerEventAction::class)->execute($stranger, $event->eventId), NotFoundException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.not_assigned')
        ->and($audit[0]['subject_id'])->toBe($event->eventId);
});

it('refuses the staff roles for the event detail', function (Role $role): void {
    $event = SubmissionsWorld::event(entries: 2);

    Thrown::by(fn () => app(ShowVolunteerEventAction::class)->execute(SubmissionsWorld::user($role), $event->eventId), ForbiddenException::class);

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
})->with([Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication]);
