<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\ReviewQueueFilter;
use App\Features\Verification\DTOs\ReviewQueueRowData;
use App\Features\Verification\Models\Queries\ReviewQueue;
use App\Features\Verification\Tests\Support\FixedSettings;
use App\Features\Verification\Tests\Support\QueryCounter;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Settings\SettingsReader;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\UserFactory;

/**
 * @return list<ReviewQueueRowData>
 */
function verificationQueue(ReviewQueueFilter $filter = new ReviewQueueFilter): array
{
    return resolve(ReviewQueue::class)->rows($filter);
}

it('lists the waiting results of the current edition oldest first', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $newer = VerificationWorld::version(VerificationWorld::event(), submittedAt: CarbonImmutable::parse('2026-12-14 05:50:00', 'UTC'));
    $older = VerificationWorld::version(VerificationWorld::event(), submittedAt: CarbonImmutable::parse('2026-12-14 05:10:00', 'UTC'));
    $reviewing = VerificationWorld::version(VerificationWorld::event(), VersionState::UnderReview, submittedAt: CarbonImmutable::parse('2026-12-14 05:30:00', 'UTC'));
    VerificationWorld::version(VerificationWorld::event(), VersionState::Approved);
    VerificationWorld::version(VerificationWorld::event(), VersionState::Rejected);

    $rows = verificationQueue();

    expect(array_map(static fn (ReviewQueueRowData $row): int => $row->versionId, $rows))->toBe([$older, $reviewing, $newer]);
    expect(array_map(static fn (ReviewQueueRowData $row): int => $row->ageMinutes, $rows))->toBe([50, 30, 10]);
});

it('colours each row by its age against the threshold setting', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(), submittedAt: CarbonImmutable::parse('2026-12-14 05:50:00', 'UTC'));
    VerificationWorld::version(VerificationWorld::event(), submittedAt: CarbonImmutable::parse('2026-12-14 05:40:00', 'UTC'));
    VerificationWorld::version(VerificationWorld::event(), submittedAt: CarbonImmutable::parse('2026-12-14 05:15:00', 'UTC'));
    VerificationWorld::version(VerificationWorld::event(), submittedAt: CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC'));

    expect(array_map(static fn (ReviewQueueRowData $row): string => $row->ageBand, verificationQueue()))->toBe(['danger', 'danger', 'warning', 'success']);

    app()->instance(SettingsReader::class, FixedSettings::sla(180));

    expect(array_map(static fn (ReviewQueueRowData $row): string => $row->ageBand, verificationQueue()))->toBe(['warning', 'success', 'success', 'success']);
});

it('keeps results of other editions out', function (): void {
    $own = VerificationWorld::version(VerificationWorld::event());
    $foreign = VerificationWorld::version(VerificationWorld::event(EditionFactory::new()->rehearsal()->active()->createOne()->id));

    $ids = array_map(static fn (ReviewQueueRowData $row): int => $row->versionId, verificationQueue());

    expect($ids)->toContain($own);
    expect($ids)->not->toContain($foreign);
});

it('narrows the queue by category, event, state and volunteer', function (): void {
    $vic = UserFactory::new()->volunteer()->createOne();
    $alpha = VerificationWorld::event();
    $beta = VerificationWorld::event();
    $first = VerificationWorld::version($alpha, createdBy: $vic->id);
    $second = VerificationWorld::version($beta, VersionState::UnderReview);

    $ids = static fn (ReviewQueueFilter $filter): array => array_map(static fn (ReviewQueueRowData $row): int => $row->versionId, verificationQueue($filter));

    expect($ids(new ReviewQueueFilter(eventId: $alpha->eventId)))->toBe([$first]);
    expect($ids(new ReviewQueueFilter(state: VersionState::UnderReview)))->toBe([$second]);
    expect($ids(new ReviewQueueFilter(state: VersionState::Submitted)))->toBe([$first]);
    expect($ids(new ReviewQueueFilter(volunteerId: $vic->id)))->toBe([$first]);
    expect($ids(new ReviewQueueFilter(state: VersionState::Approved)))->toBe([$first, $second]);
    expect($ids(new ReviewQueueFilter(categoryId: 999999)))->toBe([]);
    expect($ids(new ReviewQueueFilter(eventId: 999999)))->toBe([]);
});

it('names the round and the volunteer and shows an active claim only', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId, name: 'Semifinal');
    $vic = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Volunteer']);
    $versionId = VerificationWorld::version($event, roundId: $roundId, createdBy: $vic->id);
    $holder = UserFactory::new()->tabulator()->createOne(['name' => 'Carla Tabulator']);
    VerificationWorld::open($holder->toActorData(), $versionId);

    $row = verificationQueue()[0];

    expect($row->scopeLabel)->toBe('Semifinal');
    expect($row->volunteerName)->toBe('Vic Volunteer');
    expect($row->claimedByName)->toBe('Carla Tabulator');
    expect($row->claimExpiresAt?->toIso8601String())->toBe('2026-12-14T06:10:00+00:00');

    $clock->advance('+11 minutes');
    $expired = verificationQueue()[0];

    expect($expired->claimedByName)->toBeNull();
    expect($expired->claimExpiresAt)->toBeNull();
});

it('calls a result without an author a result of the system', function (): void {
    $event = VerificationWorld::event();
    VerificationWorld::version($event, bySystem: true);

    expect(verificationQueue()[0]->volunteerName)->toBe('System');
});

it('lists the options for the filters', function (): void {
    $vic = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Volunteer']);
    $event = VerificationWorld::event(name: 'Basketball');
    VerificationWorld::version($event, createdBy: $vic->id);
    $queue = resolve(ReviewQueue::class);

    expect($queue->eventOptions())->toBe([$event->eventId => 'Basketball']);
    expect(array_values($queue->categoryOptions()))->toHaveCount(1);
    expect($queue->volunteerOptions())->toBe([$vic->id => 'Vic Volunteer']);
});

it('stops at 100 rows', function (): void {
    $event = VerificationWorld::event(entries: 1);

    foreach (range(1, 102) as $number) {
        VerificationWorld::version($event, number: $number, submittedAt: CarbonImmutable::parse('2026-12-14 01:00:00', 'UTC')->addMinutes($number));
    }

    expect(verificationQueue())->toHaveCount(100);
});

it('asks the database the same number of questions for five rows as for twenty', function (): void {
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $event = VerificationWorld::event(entries: 1);

    foreach (range(1, 5) as $number) {
        VerificationWorld::version($event, number: $number, createdBy: $volunteer->id);
    }

    verificationQueue();

    $five = QueryCounter::during(static fn (): array => verificationQueue());

    foreach (range(6, 20) as $number) {
        VerificationWorld::version($event, number: $number, createdBy: $volunteer->id);
    }

    $twenty = QueryCounter::during(static fn (): array => verificationQueue());

    expect($twenty)->toBe($five);
});

it('names the rounds of waiting results in many events with a fixed number of queries', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $addEvent = static function (): void {
        $event = VerificationWorld::event();
        VerificationWorld::version($event, roundId: VerificationWorld::round($event->eventId));
    };

    $addEvent();
    verificationQueue();
    $one = QueryCounter::during(static fn (): array => verificationQueue());

    foreach (range(1, 10) as $ignored) {
        $addEvent();
    }

    $eleven = QueryCounter::during(static fn (): array => verificationQueue());

    expect($eleven)->toBe($one);
    expect($eleven)->toBeLessThanOrEqual(8);
});
