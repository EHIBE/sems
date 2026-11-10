<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\ReviewQueueFilterData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use Carbon\CarbonImmutable;
use Database\Factories\AttachmentFactory;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<int, ResultVersionData>  $versions
 * @return list<int>
 */
function queueVersionIds(array $versions): array
{
    return array_values(array_map(fn (ResultVersionData $version): int => $version->id, $versions));
}

function storedVersion(int $versionId): ResultVersionData
{
    return resolve(ResultVersions::class)->find($versionId) ?? throw new LogicException('The version is missing.');
}

it('reads a version with its entries in the order they were stored and its received photos', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    [$first, $second, $third] = $event->entryIds;
    $version = ResultVersionFactory::new()
        ->forEvent($event->eventId)
        ->withPhotosExpected(2)
        ->withEntries([
            ['event_entry_id' => $second, 'rank' => 1, 'raw_score' => '71.500'],
            ['event_entry_id' => $first, 'rank' => 2],
            ['event_entry_id' => $third, 'status' => EntryStatus::Forfeit],
        ])
        ->createOne();
    AttachmentFactory::new()->forVersion($version->id)->createOne();
    AttachmentFactory::new()->forVersion($version->id)->lateEvidence()->createOne();
    AttachmentFactory::new()->forVersion(ResultVersionFactory::new()->createOne()->id)->createOne();

    $found = storedVersion($version->id);

    expect($found->id)->toBe($version->id);
    expect($found->photosReceived)->toBe(2);
    expect($found->photosPending())->toBeFalse();
    expect(array_map(fn (ResultEntryData $entry): int => $entry->eventEntryId, $found->entries))->toBe([$second, $first, $third]);
    expect($found->entries[0]->rawScoreThousandths)->toBe(71500);
    expect($found->entries[1]->rawScoreThousandths)->toBeNull();
    expect($found->entries[2]->status)->toBe(EntryStatus::Forfeit);
    expect($found->entries[2]->rank)->toBeNull();
});

it('returns null for a version that does not exist', function (): void {
    expect(resolve(ResultVersions::class)->find(987654))->toBeNull();
});

it('reads a version for update exactly as it reads it for display and returns null for an unknown one', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->withPhotosExpected(1)->withRankedEntries(...$event->entryIds)->createOne();
    AttachmentFactory::new()->forVersion($version->id)->createOne();
    $versions = resolve(ResultVersions::class);

    $locked = $versions->findForUpdate($version->id);

    expect($locked)->toEqual($versions->find($version->id))
        ->and($locked?->photosReceived)->toBe(1)
        ->and($locked?->entries)->toHaveCount(2)
        ->and($versions->findForUpdate(987654))->toBeNull();
});

it('sees the state a concurrent change left behind when it reads for update', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->submitted()->createOne();
    $versions = resolve(ResultVersions::class);
    $first = $versions->find($version->id);

    DB::table('result_versions')->where('id', $version->id)->update(['state' => VersionState::UnderReview->value]);

    expect($first?->state)->toBe(VersionState::Submitted)
        ->and($versions->findForUpdate($version->id)?->state)->toBe(VersionState::UnderReview);
});

it('finds the newest version of a scope and keeps the scopes apart', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->createOne();
    $newest = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->createOne();
    $round = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->numbered(1)->submitted()->createOne();
    $versions = resolve(ResultVersions::class);

    expect($versions->latestInScope($event->eventId, null)?->id)->toBe($newest->id);
    expect($versions->latestInScope($event->eventId, $roundId)?->id)->toBe($round->id);
    expect($versions->latestInScope($event->eventId, 999999))->toBeNull();
    expect($versions->latestInScope(999999, null))->toBeNull();
});

it('lists the history of one scope newest first with every state', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->rejected()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->superseded()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(3)->approved()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->numbered(1)->submitted()->createOne();

    $history = resolve(ResultVersions::class)->history($event->eventId, null);

    expect(array_map(fn (ResultVersionData $version): int => $version->versionNumber, $history))->toBe([3, 2, 1]);
    expect(array_map(fn (ResultVersionData $version): string => $version->state->value, $history))->toBe(['approved', 'superseded', 'rejected']);
    expect(resolve(ResultVersions::class)->history($event->eventId, $roundId))->toHaveCount(1);
    expect(resolve(ResultVersions::class)->history(999999, null))->toBe([]);
});

it('finds the newest version of every scope of an event keyed by round id, zero for the final ranking', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->createOne();
    $final = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->createOne();
    $round = ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->numbered(1)->submitted()->createOne();
    $elsewhere = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($elsewhere->eventId)->createOne();

    $latest = resolve(ResultVersions::class)->latestPerScope($event->eventId);

    expect(array_keys($latest))->toEqualCanonicalizing([0, $roundId]);
    expect($latest[0]->id)->toBe($final->id);
    expect($latest[$roundId]->id)->toBe($round->id);
});

it('lists the review queue oldest submission first', function (): void {
    $first = SubmissionsWorld::event(entries: 2);
    $second = SubmissionsWorld::event(entries: 2);
    $late = ResultVersionFactory::new()->forEvent($first->eventId)->submittedAt(CarbonImmutable::parse('2026-12-14 06:10:00', 'UTC'))->createOne();
    $early = ResultVersionFactory::new()->forEvent($second->eventId)->submittedAt(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'))->createOne();
    ResultVersionFactory::new()->forEvent($second->eventId)->numbered(2)->approved()->createOne();

    $queue = resolve(ResultVersions::class)->queue(new ReviewQueueFilterData([VersionState::Submitted]));

    expect(array_map(fn (ResultVersionData $version): int => $version->id, $queue))->toBe([$early->id, $late->id]);
});

it('filters the review queue by state, event and creator and limits it', function (): void {
    $one = SubmissionsWorld::event(entries: 2);
    $two = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer();
    $submittedOne = ResultVersionFactory::new()->forEvent($one->eventId)->byUser((int) $vic->id)->submittedAt(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'))->createOne();
    $underReviewTwo = ResultVersionFactory::new()->forEvent($two->eventId)->underReview()->submittedAt(CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC'))->createOne();
    $versions = resolve(ResultVersions::class);

    expect(queueVersionIds($versions->queue(new ReviewQueueFilterData([VersionState::Submitted, VersionState::UnderReview]))))->toBe([$submittedOne->id, $underReviewTwo->id]);
    expect(queueVersionIds($versions->queue(new ReviewQueueFilterData([VersionState::UnderReview]))))->toBe([$underReviewTwo->id]);
    expect(queueVersionIds($versions->queue(new ReviewQueueFilterData([VersionState::Submitted, VersionState::UnderReview], eventIds: [$two->eventId]))))->toBe([$underReviewTwo->id]);
    expect(queueVersionIds($versions->queue(new ReviewQueueFilterData([VersionState::Submitted, VersionState::UnderReview], createdBy: (int) $vic->id))))->toBe([$submittedOne->id]);
    expect($versions->queue(new ReviewQueueFilterData([VersionState::Submitted, VersionState::UnderReview]), limit: 1))->toHaveCount(1);
    expect($versions->queue(new ReviewQueueFilterData([])))->toBe([]);
});

it('never returns more than 100 queue rows however large the limit', function (): void {
    $event = SubmissionsWorld::event(entries: 1);
    $volunteer = SubmissionsWorld::volunteer();

    foreach (range(1, 101) as $number) {
        ResultVersionFactory::new()->forEvent($event->eventId)->byUser((int) $volunteer->id)->numbered($number)->withClientUuid(null)->createOne();
    }

    expect(resolve(ResultVersions::class)->queue(new ReviewQueueFilterData([VersionState::Submitted]), limit: 100000))->toHaveCount(100);
});

it('reads many versions with a fixed number of queries', function (): void {
    $event = SubmissionsWorld::event(entries: 3);

    foreach (range(1, 8) as $number) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->superseded()->withRankedEntries(...$event->entryIds)->createOne();
    }

    $queries = QueryCounter::during(fn () => resolve(ResultVersions::class)->history($event->eventId, null));

    expect($queries)->toBeLessThanOrEqual(2);
});

it('reads the review queue with a fixed number of queries', function (): void {
    $event = SubmissionsWorld::event(entries: 3);

    foreach (range(1, 6) as $number) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->submitted()->withRankedEntries(...$event->entryIds)->createOne();
    }

    $queries = QueryCounter::during(fn () => resolve(ResultVersions::class)->queue(new ReviewQueueFilterData([VersionState::Submitted])));

    expect($queries)->toBeLessThanOrEqual(2);
});

it('lists the ids of every version of the asked events in any state and any scope', function (): void {
    $one = SubmissionsWorld::event(entries: 2);
    $two = SubmissionsWorld::event(entries: 2);
    $untouched = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($one->eventId);
    $expected = [];

    foreach (VersionState::cases() as $position => $state) {
        $expected[] = ResultVersionFactory::new()->forEvent($one->eventId)->numbered($position + 1)->state(['state' => $state])->createOne()->id;
    }

    $expected[] = ResultVersionFactory::new()->forEvent($one->eventId)->forRound($roundId)->numbered(1)->submitted()->createOne()->id;
    $expected[] = ResultVersionFactory::new()->forEvent($two->eventId)->numbered(1)->approved()->createOne()->id;
    ResultVersionFactory::new()->forEvent($untouched->eventId)->numbered(1)->approved()->createOne();

    $ids = resolve(ResultVersions::class)->idsForEvents([$two->eventId, $one->eventId]);

    expect($ids)->toBe($expected);
    expect($ids)->toBe(array_values($ids));
});

it('leaves out the versions of events that were not asked for and answers an unknown event with nothing', function (): void {
    $asked = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $mine = ResultVersionFactory::new()->forEvent($asked->eventId)->createOne();
    ResultVersionFactory::new()->forEvent($other->eventId)->createOne();
    $versions = resolve(ResultVersions::class);

    expect($versions->idsForEvents([$asked->eventId]))->toBe([$mine->id]);
    expect($versions->idsForEvents([987654]))->toBe([]);
    expect($versions->idsForEvents([]))->toBe([]);
});

it('lists the ids of the events once however often an event is repeated', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->createOne();

    expect(resolve(ResultVersions::class)->idsForEvents([$event->eventId, $event->eventId]))->toBe([$version->id]);
});

it('lists the ids of more than 100 versions without a limit', function (): void {
    $event = SubmissionsWorld::event(entries: 1);
    $volunteer = SubmissionsWorld::volunteer();
    $expected = [];

    foreach (range(1, 130) as $number) {
        $expected[] = ResultVersionFactory::new()->forEvent($event->eventId)->byUser((int) $volunteer->id)->numbered($number)->withClientUuid(null)->createOne()->id;
    }

    expect(resolve(ResultVersions::class)->idsForEvents([$event->eventId]))->toBe($expected);
});

it('lists the ids of many events with a single query and none for an empty request', function (): void {
    $eventIds = [];

    foreach (range(1, 5) as $ignored) {
        $event = SubmissionsWorld::event(entries: 2);
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->createOne();
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->createOne();
        $eventIds[] = $event->eventId;
    }

    $versions = resolve(ResultVersions::class);
    $ids = [];

    expect(QueryCounter::during(function () use ($versions, $eventIds, &$ids): void {
        $ids = $versions->idsForEvents($eventIds);
    }))->toBe(1);
    expect($ids)->toHaveCount(10);
    expect(QueryCounter::during(fn () => $versions->idsForEvents([])))->toBe(0);
});

it('reads the newest version per scope of many events and many versions by id in one query each', function (): void {
    $first = SubmissionsWorld::event();
    $second = SubmissionsWorld::event();
    $none = SubmissionsWorld::event();
    $roundId = SubmissionsWorld::round($first->eventId);
    $old = ResultVersionFactory::new()->forEvent($first->eventId)->numbered(1)->superseded()->createOne()->id;
    $newest = ResultVersionFactory::new()->forEvent($first->eventId)->numbered(2)->submitted()->createOne()->id;
    ResultVersionFactory::new()->forEvent($first->eventId)->forRound($roundId)->submitted()->createOne();
    $only = ResultVersionFactory::new()->forEvent($second->eventId)->submitted()->createOne()->id;
    $versions = resolve(ResultVersions::class);
    $eventIds = [$first->eventId, $second->eventId, $none->eventId, $first->eventId];

    expect($versions->latestPerScopeForEvents($eventIds))->toEqual([
        $first->eventId => $versions->latestPerScope($first->eventId),
        $second->eventId => $versions->latestPerScope($second->eventId),
    ]);
    expect($versions->findMany([$newest, $old, 999999, $only, $newest]))->toEqual([
        $newest => $versions->find($newest),
        $old => $versions->find($old),
        $only => $versions->find($only),
    ]);
    expect(QueryCounter::during(static fn (): array => $versions->latestPerScopeForEvents($eventIds)))->toBe(2);
    expect(QueryCounter::during(static fn (): array => $versions->findMany([$newest, $old, $only])))->toBe(2);
    expect(QueryCounter::during(static fn (): array => [$versions->latestPerScopeForEvents([]), $versions->findMany([])]))->toBe(0);
});
