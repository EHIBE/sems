<?php

declare(strict_types=1);

use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\DTOs\OfficialResultData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Enums\ResultView;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Tests\Support\EventFixture;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;

beforeEach(function (): void {
    SubmissionsWorld::freezeClock('2026-12-14 12:00:00');
});

/**
 * @param  array<int, ResultEntryData>  $entries
 * @return list<int>
 */
function officialRankOrder(array $entries): array
{
    return array_values(array_map(fn (ResultEntryData $entry): int => $entry->eventEntryId, $entries));
}

function officialFactory(EventFixture $event, int $number): ResultVersionFactory
{
    return ResultVersionFactory::new()->forEvent($event->eventId)->numbered($number)->withRankedEntries(...$event->entryIds);
}

it('returns nothing for an empty list of events', function (ResultView $view): void {
    expect(resolve(OfficialResults::class)->forEvents([], $view))->toBe([]);
})->with(ResultView::cases());

it('official view holds the approved or locked final ranking of each event', function (VersionState $state): void {
    $event = SubmissionsWorld::event(entries: 3);
    $version = officialFactory($event, 1)->state(['state' => $state, 'approved_at' => '2026-12-14 06:00:00', 'release_at' => '2026-12-14 08:00:00'])->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Official);

    expect(array_keys($results))->toBe([$event->eventId]);
    expect($results[$event->eventId])->toBeInstanceOf(OfficialResultData::class);
    expect($results[$event->eventId]->versionId)->toBe($version->id);
    expect($results[$event->eventId]->state)->toBe($state);
    expect($results[$event->eventId]->corrected)->toBeFalse();
    expect($results[$event->eventId]->approvedAt?->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
    expect($results[$event->eventId]->releaseAt?->toIso8601String())->toBe('2026-12-14T08:00:00+00:00');
    expect($results[$event->eventId]->publishedAt)->toBeNull();
    expect(officialRankOrder($results[$event->eventId]->entries))->toBe($event->entryIds);
    expect($results[$event->eventId]->previousPublishedEntries)->toBe([]);
})->with([VersionState::Approved, VersionState::Locked]);

it('official view leaves out events without an approved final ranking and ignores rounds', function (): void {
    $submitted = SubmissionsWorld::event(entries: 2);
    $roundOnly = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($roundOnly->eventId);
    $untouched = SubmissionsWorld::event(entries: 2);
    officialFactory($submitted, 1)->submitted()->createOne();
    officialFactory($roundOnly, 1)->forRound($roundId)->approved()->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$submitted->eventId, $roundOnly->eventId, $untouched->eventId], ResultView::Official);

    expect($results)->toBe([]);
});

it('official view keeps the previous approved version official while a reopened copy is being edited', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $approved = officialFactory($event, 1)->approved()->createOne();
    officialFactory($event, 2)->reopened($approved->id)->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Official);

    expect($results[$event->eventId]->versionId)->toBe($approved->id);
});

it('official view follows a correction and tags it as corrected', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    officialFactory($event, 1)->superseded()->createOne();
    $corrected = officialFactory($event, 2)->approved()->corrected()->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Official);

    expect($results[$event->eventId]->versionId)->toBe($corrected->id);
    expect($results[$event->eventId]->corrected)->toBeTrue();
});

it('projected view adds the unreviewed final rankings', function (VersionState $state): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = officialFactory($event, 1)->state(['state' => $state])->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Projected);

    expect($results[$event->eventId]->versionId)->toBe($version->id);
    expect($results[$event->eventId]->state)->toBe($state);
})->with([VersionState::Submitted, VersionState::UnderReview, VersionState::Approved, VersionState::Locked]);

it('projected view prefers the official version over a newer unreviewed one', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $approved = officialFactory($event, 1)->approved()->createOne();
    officialFactory($event, 2)->submitted()->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Projected);

    expect($results[$event->eventId]->versionId)->toBe($approved->id);
});

it('projected view skips rejected, reopened, superseded and discarded versions and rounds', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    officialFactory($event, 1)->rejected()->createOne();
    officialFactory($event, 2)->reopened()->createOne();
    officialFactory($event, 3)->superseded()->createOne();
    officialFactory($event, 4)->discarded()->createOne();
    officialFactory($event, 1)->forRound($roundId)->submitted()->createOne();

    expect(resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Projected))->toBe([]);
});

it('projected view takes the newest unreviewed version', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    officialFactory($event, 1)->rejected()->createOne();
    $newest = officialFactory($event, 2)->underReview()->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Projected);

    expect($results[$event->eventId]->versionId)->toBe($newest->id);
});

it('released view holds only versions that were published and never an approved one waiting for its time', function (): void {
    $waiting = SubmissionsWorld::event(entries: 2);
    $released = SubmissionsWorld::event(entries: 2);
    officialFactory($waiting, 1)->approved()->createOne();
    $published = officialFactory($released, 1)->approved()->published(CarbonImmutable::parse('2026-12-14 11:00:00', 'UTC'))->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$waiting->eventId, $released->eventId], ResultView::Released);

    expect(array_keys($results))->toBe([$released->eventId]);
    expect($results[$released->eventId]->versionId)->toBe($published->id);
    expect($results[$released->eventId]->publishedAt?->toIso8601String())->toBe('2026-12-14T11:00:00+00:00');
    expect($results[$released->eventId]->previousPublishedEntries)->toBe([]);
});

it('released view keeps the old published version public until the correction is published', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $old = officialFactory($event, 1)->superseded()->published(CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC'))->createOne();
    officialFactory($event, 2)->approved()->corrected()->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Released);

    expect($results[$event->eventId]->versionId)->toBe($old->id);
    expect($results[$event->eventId]->previousPublishedEntries)->toBe([]);
});

it('released view shows the previous ranks beside a correction published less than a day ago', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    [$first, $second] = $event->entryIds;
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->published(CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC'))->withRankedEntries($first, $second)->createOne();
    $corrected = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->corrected()->published(CarbonImmutable::parse('2026-12-14 11:00:00', 'UTC'))->withRankedEntries($second, $first)->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Released);

    expect($results[$event->eventId]->versionId)->toBe($corrected->id);
    expect($results[$event->eventId]->corrected)->toBeTrue();
    expect(officialRankOrder($results[$event->eventId]->entries))->toBe([$second, $first]);
    expect(officialRankOrder($results[$event->eventId]->previousPublishedEntries))->toBe([$first, $second]);
});

it('released view drops the previous ranks once a day has passed since the correction was published', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->published(CarbonImmutable::parse('2026-12-12 09:00:00', 'UTC'))->withRankedEntries(...$event->entryIds)->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->corrected()->published(CarbonImmutable::parse('2026-12-13 12:00:00', 'UTC'))->withRankedEntries(...$event->entryIds)->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Released);

    expect($results[$event->eventId]->previousPublishedEntries)->toBe([]);
});

it('released view keeps the previous ranks right up to the end of the 24 hours', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->published(CarbonImmutable::parse('2026-12-12 09:00:00', 'UTC'))->withRankedEntries(...$event->entryIds)->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->corrected()->published(CarbonImmutable::parse('2026-12-13 12:00:01', 'UTC'))->withRankedEntries(...$event->entryIds)->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Released);

    expect($results[$event->eventId]->previousPublishedEntries)->toHaveCount(2);
});

it('released view shows no previous ranks beside a version that is not a correction', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->published(CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC'))->withRankedEntries(...$event->entryIds)->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->published(CarbonImmutable::parse('2026-12-14 11:00:00', 'UTC'))->withRankedEntries(...$event->entryIds)->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Released);

    expect($results[$event->eventId]->corrected)->toBeFalse();
    expect($results[$event->eventId]->previousPublishedEntries)->toBe([]);
});

it('released view treats the approved revision of a reopen as a correction', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $old = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->published(CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC'))->withRankedEntries(...$event->entryIds)->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->approved()->published(CarbonImmutable::parse('2026-12-14 11:00:00', 'UTC'))->state(['reopened_from_id' => $old->id])->withRankedEntries(...array_reverse($event->entryIds))->createOne();

    $results = resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Released);

    expect($results[$event->eventId]->corrected)->toBeTrue();
    expect(officialRankOrder($results[$event->eventId]->previousPublishedEntries))->toBe($event->entryIds);
});

it('released view ignores a round result that was published', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    officialFactory($event, 1)->forRound($roundId)->approved()->published()->createOne();

    expect(resolve(OfficialResults::class)->forEvents([$event->eventId], ResultView::Released))->toBe([]);
});

it('reads many events with a fixed number of queries in every view', function (ResultView $view): void {
    $events = [];

    foreach (range(1, 6) as $ignored) {
        $event = SubmissionsWorld::event(entries: 3);
        officialFactory($event, 1)->approved()->published()->createOne();
        $events[] = $event->eventId;
    }

    $queries = QueryCounter::during(fn () => resolve(OfficialResults::class)->forEvents($events, $view));

    expect($queries)->toBeLessThanOrEqual(2);
})->with(ResultView::cases());
