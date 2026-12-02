<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\Listeners\SubmitBracketRanking;
use App\Features\Verification\Tests\Support\EventFixture;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Illuminate\Support\Facades\DB;

/**
 * @param  int|array{0: int, 1: SideOutcome}  $first
 * @param  int|array{0: int, 1: SideOutcome}  $second
 */
function bracketMatch(EventFixture $event, int $sequence, BracketSide $bracket, string $name, int|array $first, int|array $second): int
{
    $round = RoundFactory::new()->forEvent($event->eventId)->inSequence($sequence)->inBracket($bracket, 1, $sequence)->createOne(['name' => $name]);

    foreach ([1 => $first, 2 => $second] as $side => $value) {
        $factory = RoundSideFactory::new()->forRound($round->id, $side);
        (is_int($value) ? $factory->entry($value) : $factory->source($value[0], $value[1]))->create();
    }

    return $round->id;
}

/**
 * @param  list<int>  $order
 */
function approveBracketMatch(EventFixture $event, int $roundId, array $order): void
{
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event, roundId: $roundId, order: $order);
    VerificationWorld::open($tabulator, $versionId);
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($versionId, 1));
}

function finalRankingCount(int $eventId): int
{
    return DB::table('result_versions')->where('event_id', $eventId)->whereNull('round_id')->count();
}

it('submits the final ranking from the bracket for COA once the last match is approved', function (): void {
    $event = VerificationWorld::event(entries: 2);
    DB::table('events')->where('id', $event->eventId)->update(['competition_format' => 'single_elimination']);
    [$first, $second] = $event->entryIds;
    $final = bracketMatch($event, 1, BracketSide::Winners, 'Final', $first, $second);

    approveBracketMatch($event, $final, [$second, $first]);

    $ranking = VerificationWorld::versionData(VerificationWorld::newestVersionId($event->eventId));

    expect(finalRankingCount($event->eventId))->toBe(1)
        ->and($ranking->isFinalRanking())->toBeTrue()
        ->and($ranking->state)->toBe(VersionState::Submitted)
        ->and($ranking->createdBy)->toBeNull()
        ->and($ranking->remarks)->toBe(SubmitBracketRanking::REMARKS)
        ->and(array_map(static fn (ResultEntryData $entry): array => [$entry->eventEntryId, $entry->rank], array_values($ranking->entries)))->toEqualCanonicalizing([[$second, 1], [$first, 2]])
        ->and(VerificationWorld::officialVersion($event->eventId))->toBeNull();
});

it('waits for the grand final before it submits a double elimination ranking', function (): void {
    $event = VerificationWorld::event(entries: 2);
    DB::table('events')->where('id', $event->eventId)->update(['competition_format' => 'double_elimination']);
    [$first, $second] = $event->entryIds;
    $opening = bracketMatch($event, 1, BracketSide::Winners, 'Winners Final', $first, $second);
    $grandFinal = bracketMatch($event, 2, BracketSide::GrandFinal, 'Grand Final', [$opening, SideOutcome::Winner], [$opening, SideOutcome::Loser]);
    $reset = RoundFactory::new()->forEvent($event->eventId)->inSequence(3)->inBracket(BracketSide::GrandFinal, 2, 1, isConditional: true)->createOne(['name' => 'Grand Final Reset']);
    RoundSideFactory::new()->forRound($reset->id, 1)->source($grandFinal, SideOutcome::Winner)->create();
    RoundSideFactory::new()->forRound($reset->id, 2)->source($grandFinal, SideOutcome::Loser)->create();

    approveBracketMatch($event, $opening, [$first, $second]);

    expect(finalRankingCount($event->eventId))->toBe(0);

    approveBracketMatch($event, $grandFinal, [$first, $second]);

    expect(finalRankingCount($event->eventId))->toBe(1);
});

it('leaves a Final ranking only event to its volunteer', function (): void {
    $event = VerificationWorld::event(entries: 2);
    [$first, $second] = $event->entryIds;
    $round = bracketMatch($event, 1, BracketSide::Winners, 'Final', $first, $second);

    approveBracketMatch($event, $round, [$first, $second]);

    expect(finalRankingCount($event->eventId))->toBe(0);
});

it('places a round robin and final by the final and then the league table', function (): void {
    $event = VerificationWorld::event(entries: 3);
    DB::table('events')->where('id', $event->eventId)->update(['competition_format' => 'round_robin_final']);
    [$first, $second, $third] = $event->entryIds;
    $league = [
        [bracketMatch($event, 1, BracketSide::Group, 'Round 1', $first, $second), [$first, $second]],
        [bracketMatch($event, 2, BracketSide::Group, 'Round 2', $first, $third), [$first, $third]],
        [bracketMatch($event, 3, BracketSide::Group, 'Round 3', $second, $third), [$second, $third]],
    ];
    $final = RoundFactory::new()->forEvent($event->eventId)->inSequence(4)->inBracket(BracketSide::Final, 4, 1)->createOne(['name' => 'Final']);

    foreach ($league as [$roundId, $order]) {
        approveBracketMatch($event, $roundId, $order);
    }

    expect(finalRankingCount($event->eventId))->toBe(0);

    approveBracketMatch($event, $final->id, [$second, $first]);

    $ranking = VerificationWorld::versionData(VerificationWorld::newestVersionId($event->eventId));

    expect(array_map(static fn (ResultEntryData $entry): array => [$entry->eventEntryId, $entry->rank], array_values($ranking->entries)))
        ->toEqualCanonicalizing([[$second, 1], [$first, 2], [$third, 3]]);
});
