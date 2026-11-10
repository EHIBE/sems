<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\ActivityRowData;
use App\Features\Verification\DTOs\DecisionData;
use App\Features\Verification\DTOs\DecisionFeedRowData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Queries\ActivityFeed;
use App\Features\Verification\Models\Queries\Decisions;
use App\Features\Verification\Models\Queries\EloquentRejectionReasons;
use App\Features\Verification\Tests\Support\QueryCounter;
use App\Features\Verification\Tests\Support\VerificationWorld;
use Database\Factories\DecisionFactory;
use Database\Factories\EditionFactory;
use Database\Factories\UserFactory;

it('gives the decisions of the given results oldest first', function (): void {
    $event = VerificationWorld::event();
    $first = VerificationWorld::version($event, VersionState::Superseded);
    $second = VerificationWorld::version($event, number: 2);
    $other = VerificationWorld::version(VerificationWorld::event());
    DecisionFactory::new()->forVersion($second)->note('Third')->createOne();
    DecisionFactory::new()->forVersion($first)->note('First')->createOne();
    DecisionFactory::new()->forVersion($other)->note('Elsewhere')->createOne();

    $reasons = array_map(static fn (DecisionData $decision): ?string => $decision->reason, resolve(Decisions::class)->forVersions([$first, $second]));

    expect($reasons)->toBe(['Third', 'First']);
    expect(resolve(Decisions::class)->forVersions([]))->toBe([]);
});

it('feeds the decisions of the given events newest first and pages them', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $foreign = VerificationWorld::version(VerificationWorld::event());

    foreach (range(1, 7) as $number) {
        DecisionFactory::new()->forVersion($versionId)->note("Note {$number}")->createOne();
    }

    DecisionFactory::new()->forVersion($foreign)->note('Elsewhere')->createOne();

    $decisions = resolve(Decisions::class);
    $first = $decisions->feed([$event->eventId], 1, 5);
    $second = $decisions->feed([$event->eventId], 2, 5);

    expect($first->total())->toBe(7);
    expect(array_map(static fn (DecisionFeedRowData $row): ?string => $row->reason, $first->items()))->toBe(['Note 7', 'Note 6', 'Note 5', 'Note 4', 'Note 3']);
    expect(array_map(static fn (DecisionFeedRowData $row): ?string => $row->reason, $second->items()))->toBe(['Note 2', 'Note 1']);
    expect($first->items()[0]->eventId)->toBe($event->eventId);
    expect($first->items()[0]->roundId)->toBeNull();
    expect($first->items()[0]->versionNumber)->toBe(1);
});

it('feeds nothing for no events and clamps the page size', function (): void {
    $event = VerificationWorld::event();
    DecisionFactory::new()->forVersion(VerificationWorld::version($event))->note('A note')->createOne();
    $decisions = resolve(Decisions::class);

    expect($decisions->feed([], 1, 25)->items())->toBe([]);
    expect($decisions->feed([$event->eventId], 0, 0)->perPage())->toBe(1);
    expect($decisions->feed([$event->eventId], 1, 5000)->perPage())->toBe(Decisions::MAX_PER_PAGE);
});

it('can keep just one kind of decision in the feed', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    DecisionFactory::new()->forVersion($versionId)->note('A note')->createOne();
    DecisionFactory::new()->forVersion($versionId)->rejected('Rejected for a reason')->createOne();

    $notes = resolve(Decisions::class)->feed([$event->eventId], 1, 25, VerificationDecision::Note);

    expect(array_map(static fn (DecisionFeedRowData $row): ?string => $row->reason, $notes->items()))->toBe(['A note']);
});

it('returns the latest rejection reason of each result in one pass', function (): void {
    $event = VerificationWorld::event();
    $rejectedTwice = VerificationWorld::version($event, VersionState::Rejected);
    $rejectedWithoutReason = VerificationWorld::version($event, VersionState::Rejected, number: 2);
    $approved = VerificationWorld::version($event, VersionState::Approved, number: 3);
    DecisionFactory::new()->forVersion($rejectedTwice)->rejected('First reason')->createOne();
    DecisionFactory::new()->forVersion($rejectedTwice)->rejected('Second reason')->createOne();
    DecisionFactory::new()->forVersion($rejectedWithoutReason)->of(VerificationDecision::Rejected, VersionState::Submitted, VersionState::Rejected)->createOne();
    DecisionFactory::new()->forVersion($approved)->note('Not a rejection')->createOne();
    $reasons = resolve(EloquentRejectionReasons::class);

    expect($reasons->forVersions([$rejectedTwice, $rejectedWithoutReason, $approved, 999999]))->toBe([$rejectedTwice => 'Second reason']);
    expect($reasons->forVersions([]))->toBe([]);
    expect(QueryCounter::during(static fn (): array => $reasons->forVersions([$rejectedTwice, $rejectedWithoutReason, $approved])))->toBe(1);
});

it('names who decided, the round and the event in the activity feed with a fixed number of queries', function (): void {
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    $roundVersion = VerificationWorld::version($event, roundId: $roundId);
    $finalVersion = VerificationWorld::version($event, number: 2);
    $tabulator = UserFactory::new()->tabulator()->createOne(['name' => 'Carla Tabulator']);

    foreach (range(1, 20) as $number) {
        DecisionFactory::new()->forVersion($finalVersion)->decidedBy($tabulator->id)->note("More {$number}")->createOne();
    }

    DecisionFactory::new()->forVersion($finalVersion)->decidedBy($tabulator->id)->note('Final note')->createOne();
    DecisionFactory::new()->forVersion($roundVersion)->decidedBy(null)->note('Round note')->createOne();

    $rows = array_values(resolve(ActivityFeed::class)->page(1, 25, false)->items());

    expect($rows)->toHaveCount(22);
    expect($rows[0]->reason)->toBe('Round note');
    expect($rows[0]->decidedBy)->toBe('System');
    expect($rows[0]->scopeLabel)->not->toBe('Final ranking');
    expect($rows[1]->decidedBy)->toBe('Carla Tabulator');
    expect($rows[1]->scopeLabel)->toBe('Final ranking');
    expect($rows[1]->versionNumber)->toBe(2);

    $small = QueryCounter::during(static fn () => resolve(ActivityFeed::class)->page(1, 2, false));
    $large = QueryCounter::during(static fn () => resolve(ActivityFeed::class)->page(1, 25, false));

    expect($large)->toBe($small);
});

it('leaves the decisions of other editions out of the activity feed', function (): void {
    $own = VerificationWorld::event();
    $foreign = VerificationWorld::event(EditionFactory::new()->rehearsal()->active()->createOne()->id);
    DecisionFactory::new()->forVersion(VerificationWorld::version($own))->note('Real')->createOne();
    DecisionFactory::new()->forVersion(VerificationWorld::version($foreign))->note('Rehearsal')->createOne();

    $rows = array_values(resolve(ActivityFeed::class)->page(1, 25, false)->items());

    expect(array_map(static fn (ActivityRowData $row): ?string => $row->reason, $rows))->toBe(['Real']);
});

it('feeds the decisions about results of many events with a fixed number of queries', function (): void {
    $decide = static function (): void {
        $event = VerificationWorld::event();
        DecisionFactory::new()->forVersion(VerificationWorld::version($event, roundId: VerificationWorld::round($event->eventId)))->note('Round note')->createOne();
        DecisionFactory::new()->forVersion(VerificationWorld::version($event))->note('Final note')->createOne();
    };

    $decide();
    resolve(ActivityFeed::class)->page(1, 25, false);
    $one = QueryCounter::during(static fn () => resolve(ActivityFeed::class)->page(1, 25, false));

    foreach (range(1, 10) as $ignored) {
        $decide();
    }

    $eleven = QueryCounter::during(static fn () => resolve(ActivityFeed::class)->page(1, 25, false));

    expect($eleven)->toBe($one);
    expect($eleven)->toBeLessThanOrEqual(10);
});
