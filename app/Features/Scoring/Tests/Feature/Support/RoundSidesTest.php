<?php

declare(strict_types=1);

use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\ResolvedSideData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Support\RoundSides;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\ResultEntryFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Illuminate\Support\Facades\DB;

/**
 * @return array{event: int, entries: list<int>, round1: Round, final: Round}
 */
function sidesBracket(): array
{
    $event = EventFactory::new()->createOne();
    $entries = [];

    foreach (range(1, 2) as $ignored) {
        $entries[] = EventEntryFactory::new()->forEvent($event->id)->createOne()->id;
    }

    $round1 = RoundFactory::new()->forEvent($event->id)->inSequence(1)->match()->createOne(['name' => 'Round 1']);
    RoundSideFactory::new()->forRound($round1->id, 1)->entry($entries[0])->create();
    RoundSideFactory::new()->forRound($round1->id, 2)->entry($entries[1])->create();
    $final = RoundFactory::new()->forEvent($event->id)->inSequence(2)->match()->createOne(['name' => 'Round 2']);
    RoundSideFactory::new()->forRound($final->id, 1)->source($round1->id, SideOutcome::Winner)->create();
    RoundSideFactory::new()->forRound($final->id, 2)->source($round1->id, SideOutcome::Loser)->create();

    return ['event' => $event->id, 'entries' => $entries, 'round1' => $round1, 'final' => $final];
}

/**
 * @param  array<int, array{0: int, 1: int|null, 2: string}>  $entries  event entry id, rank and status
 */
function approveRound(int $eventId, Round $round, array $entries): void
{
    $version = ResultVersionFactory::new()->createOne(['event_id' => $eventId, 'round_id' => $round->id, 'state' => 'approved']);

    foreach ($entries as [$entryId, $rank, $status]) {
        ResultEntryFactory::new()->create(['result_version_id' => $version->id, 'event_entry_id' => $entryId, 'rank' => $rank, 'status' => $status]);
    }

    DB::table('rounds')->where('id', $round->id)->update(['official_version_id' => $version->id]);
}

/**
 * @return list<ResolvedSideData>
 */
function finalSides(Round $final): array
{
    $round = app(RoundCatalog::class)->find($final->id);

    return $round === null ? [] : app(RoundSides::class)->resolve([$round])[$final->id] ?? [];
}

it('shows the placeholders of a later round until its source round is approved', function (): void {
    $bracket = sidesBracket();

    expect(finalSides($bracket['final']))->toEqual([
        new ResolvedSideData(1, null, 'Winner of Round 1'),
        new ResolvedSideData(2, null, 'Loser of Round 1'),
    ]);
});

it('resolves the winner and the loser once the source round has an official result', function (): void {
    $bracket = sidesBracket();
    [$home, $away] = $bracket['entries'];
    approveRound($bracket['event'], $bracket['round1'], [[$home, 2, 'competing'], [$away, 1, 'competing']]);

    expect(finalSides($bracket['final']))->toEqual([
        new ResolvedSideData(1, $away, 'Winner of Round 1'),
        new ResolvedSideData(2, $home, 'Loser of Round 1'),
    ]);
});

it('treats the side that forfeits a walkover as the loser', function (): void {
    $bracket = sidesBracket();
    [$home, $away] = $bracket['entries'];
    approveRound($bracket['event'], $bracket['round1'], [[$home, 1, 'competing'], [$away, null, 'forfeit']]);

    expect(array_map(static fn (ResolvedSideData $side): ?int => $side->eventEntryId, finalSides($bracket['final'])))->toBe([$home, $away]);
});

it('leaves both placeholders when the source round is a draw', function (): void {
    $bracket = sidesBracket();
    [$home, $away] = $bracket['entries'];
    approveRound($bracket['event'], $bracket['round1'], [[$home, 1, 'competing'], [$away, 1, 'competing']]);

    expect(array_map(static fn (ResolvedSideData $side): bool => $side->isResolved(), finalSides($bracket['final'])))->toBe([false, false]);
});

it('resolves the sides of many rounds in a constant number of queries', function (): void {
    $bracket = sidesBracket();
    [$home, $away] = $bracket['entries'];
    approveRound($bracket['event'], $bracket['round1'], [[$home, 1, 'competing'], [$away, 2, 'competing']]);
    $rounds = app(RoundCatalog::class)->forEvent($bracket['event']);

    DB::enableQueryLog();
    app(RoundSides::class)->resolve($rounds);

    expect(DB::getQueryLog())->toHaveCount(1);
});

/**
 * @return array{event: int, entries: list<int>, league: Round, final: Round}
 */
function leagueFinalBracket(): array
{
    $event = EventFactory::new()->createOne(['competition_format' => CompetitionFormat::RoundRobinFinal]);
    $entries = [];

    foreach (range(1, 2) as $ignored) {
        $entries[] = EventEntryFactory::new()->forEvent($event->id)->createOne()->id;
    }

    $league = RoundFactory::new()->forEvent($event->id)->inSequence(1)->match()->createOne(['name' => 'Round 1', 'bracket' => BracketSide::Group, 'bracket_round' => 1, 'bracket_position' => 1]);
    RoundSideFactory::new()->forRound($league->id, 1)->entry($entries[0])->create();
    RoundSideFactory::new()->forRound($league->id, 2)->entry($entries[1])->create();
    $final = RoundFactory::new()->forEvent($event->id)->inSequence(2)->match()->createOne(['name' => 'Final', 'bracket' => BracketSide::Final, 'bracket_round' => 2, 'bracket_position' => 1]);

    return ['event' => $event->id, 'entries' => $entries, 'league' => $league, 'final' => $final];
}

it('waits for league ranks 1 and 2 before the league final has teams', function (): void {
    $bracket = leagueFinalBracket();

    expect(finalSides($bracket['final']))->toEqual([
        new ResolvedSideData(1, null, 'League rank 1'),
        new ResolvedSideData(2, null, 'League rank 2'),
    ]);
});

it('resolves the league final to league ranks 1 and 2 once every league match is approved', function (): void {
    $bracket = leagueFinalBracket();
    [$home, $away] = $bracket['entries'];
    approveRound($bracket['event'], $bracket['league'], [[$home, 2, 'competing'], [$away, 1, 'competing']]);

    expect(finalSides($bracket['final']))->toEqual([
        new ResolvedSideData(1, $away, 'League rank 1'),
        new ResolvedSideData(2, $home, 'League rank 2'),
    ]);
});
