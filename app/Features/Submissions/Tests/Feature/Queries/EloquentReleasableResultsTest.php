<?php

declare(strict_types=1);

use App\Features\Submissions\Contracts\ReleasableResults;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\DB;

function releaseNow(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-14 10:00:00', 'UTC');
}

it('lists the approved and locked final rankings whose release time has come and that are not yet published', function (): void {
    $edition = SubmissionsWorld::activeEdition();
    $first = SubmissionsWorld::event($edition, entries: 2);
    $second = SubmissionsWorld::event($edition, entries: 2);
    $later = ResultVersionFactory::new()->forEvent($first->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 09:30:00', 'UTC'))->createOne();
    $earlier = ResultVersionFactory::new()->forEvent($second->eventId)->locked()->releasingAt(CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC'))->createOne();

    $due = resolve(ReleasableResults::class)->dueVersionIds($edition, releaseNow());

    expect($due)->toBe([$earlier->id, $later->id]);
});

it('includes a version whose release time is exactly now and leaves out one a second later', function (): void {
    $edition = SubmissionsWorld::activeEdition();
    $event = SubmissionsWorld::event($edition, entries: 2);
    $other = SubmissionsWorld::event($edition, entries: 2);
    $exact = ResultVersionFactory::new()->forEvent($event->eventId)->approved(releaseAt: releaseNow())->createOne();
    ResultVersionFactory::new()->forEvent($other->eventId)->approved(releaseAt: releaseNow()->addSecond())->createOne();

    expect(resolve(ReleasableResults::class)->dueVersionIds($edition, releaseNow()))->toBe([$exact->id]);
});

it('leaves out published versions, round results and versions that are not official', function (): void {
    $edition = SubmissionsWorld::activeEdition();
    $event = SubmissionsWorld::event($edition, entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    $due = CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC');
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->approved(releaseAt: $due)->published()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->numbered(1)->approved(releaseAt: $due)->createOne();

    foreach ([VersionState::Submitted, VersionState::UnderReview, VersionState::Rejected, VersionState::Reopened, VersionState::Superseded, VersionState::Discarded] as $index => $state) {
        ResultVersionFactory::new()->forEvent($event->eventId)->numbered($index + 2)->state(['state' => $state, 'release_at' => $due])->createOne();
    }

    expect(resolve(ReleasableResults::class)->dueVersionIds($edition, releaseNow()))->toBe([]);
    expect(resolve(ReleasableResults::class)->oldestDueSince($edition, releaseNow()))->toBeNull();
});

it('only looks at the events of the edition it is asked about', function (): void {
    $real = SubmissionsWorld::activeEdition();
    $rehearsal = SubmissionsWorld::rehearsalEdition();
    $realEvent = SubmissionsWorld::event($real, entries: 2);
    $rehearsalEvent = SubmissionsWorld::event($rehearsal, entries: 2);
    $due = CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC');
    $realVersion = ResultVersionFactory::new()->forEvent($realEvent->eventId)->approved(releaseAt: $due)->createOne();
    $rehearsalVersion = ResultVersionFactory::new()->forEvent($rehearsalEvent->eventId)->approved(releaseAt: $due)->createOne();
    $releasable = resolve(ReleasableResults::class);

    expect($releasable->dueVersionIds($real, releaseNow()))->toBe([$realVersion->id]);
    expect($releasable->dueVersionIds($rehearsal, releaseNow()))->toBe([$rehearsalVersion->id]);
    expect($releasable->dueVersionIds(999999, releaseNow()))->toBe([]);
});

it('reports the release time of the oldest due version', function (): void {
    $edition = SubmissionsWorld::activeEdition();
    $first = SubmissionsWorld::event($edition, entries: 2);
    $second = SubmissionsWorld::event($edition, entries: 2);
    ResultVersionFactory::new()->forEvent($first->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 09:30:00', 'UTC'))->createOne();
    ResultVersionFactory::new()->forEvent($second->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 08:45:00', 'UTC'))->createOne();

    $oldest = resolve(ReleasableResults::class)->oldestDueSince($edition, releaseNow());

    expect($oldest?->toIso8601String())->toBe('2026-12-14T08:45:00+00:00');
});

it('finds no due version for an edition without events', function (): void {
    $edition = SubmissionsWorld::activeEdition();

    expect(resolve(ReleasableResults::class)->dueVersionIds($edition, releaseNow()))->toBe([]);
    expect(resolve(ReleasableResults::class)->oldestDueSince($edition, releaseNow()))->toBeNull();
});

it('leaves out the results of a segment and of an event that never releases publicly', function (): void {
    $edition = SubmissionsWorld::activeEdition();
    $pageant = SubmissionsWorld::event($edition, entries: 2);
    $segment = SubmissionsWorld::event($edition, entries: 2);
    $hidden = SubmissionsWorld::event($edition, entries: 2);
    DB::table('events')->where('id', $pageant->eventId)->update(['is_pageant' => true]);
    DB::table('events')->where('id', $segment->eventId)->update(['parent_event_id' => $pageant->eventId, 'segment_weight' => '100.00']);
    DB::table('events')->where('id', $hidden->eventId)->update(['releases_results' => false]);
    $due = CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC');
    $crown = ResultVersionFactory::new()->forEvent($pageant->eventId)->approved(releaseAt: $due)->createOne();
    ResultVersionFactory::new()->forEvent($segment->eventId)->approved(releaseAt: $due)->createOne();
    ResultVersionFactory::new()->forEvent($hidden->eventId)->approved(releaseAt: $due)->createOne();

    expect(resolve(ReleasableResults::class)->dueVersionIds($edition, releaseNow()))->toBe([$crown->id]);
});
