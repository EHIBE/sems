<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Scoring\Actions\GenerateBracketAction;
use App\Features\Scoring\Contracts\BracketView;
use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\DTOs\BracketViewData;
use App\Features\Scoring\DTOs\GenerateBracketData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\MatchState;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Tests\Support\FakeEventCatalog;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use Database\Factories\EventEntryFactory;
use Illuminate\Support\Facades\DB;

/**
 * @param  list<int>  $entryIds
 * @return list<RoundData>
 */
function viewedBracket(CompetitionFormat $format, array $entryIds, int $eventId = 7, ?FakeEventCatalog $catalog = null): array
{
    ScoringWorld::event($catalog ?? ScoringWorld::catalog(), $eventId, $entryIds, format: $format);

    foreach ($entryIds as $entryId) {
        EventEntryFactory::new()->forEvent($eventId)->createOne(['id' => $entryId]);
    }

    return app(GenerateBracketAction::class)->execute(User::factory()->organizer()->create()->toActorData(), new GenerateBracketData($eventId, $entryIds));
}

/**
 * @param  array<int, int>  $ranks
 */
function matchResult(int $roundId, array $ranks, string $state = 'approved', int $eventId = 7): void
{
    $versionId = DB::table('result_versions')->insertGetId([
        'event_id' => $eventId,
        'round_id' => $roundId,
        'version_number' => 1,
        'state' => $state,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ($ranks as $entryId => $rank) {
        DB::table('result_entries')->insert(['result_version_id' => $versionId, 'event_entry_id' => $entryId, 'status' => 'competing', 'rank' => $rank, 'raw_score' => null, 'created_at' => now()]);
    }

    if ($state === 'approved') {
        Round::query()->whereKey($roundId)->update(['official_version_id' => $versionId]);
    }
}

function viewMatch(BracketViewData $view, string $name): BracketMatchViewData
{
    return array_find($view->matches, static fn (BracketMatchViewData $match): bool => $match->name === $name) ?? throw new RuntimeException("No match {$name}.");
}

it('advances the winner of an approved match and marks a submitted one as awaiting approval', function (): void {
    [$first, $second] = viewedBracket(CompetitionFormat::SingleElimination, [11, 12, 13, 14]);
    matchResult($first->id, [11 => 2, 14 => 1]);
    matchResult($second->id, [12 => 1, 13 => 2], 'submitted');

    $view = app(BracketView::class)->forEvent(7);

    expect(viewMatch($view, 'Semifinal 1')->state)->toBe(MatchState::Decided)
        ->and(viewMatch($view, 'Semifinal 2')->state)->toBe(MatchState::AwaitingApproval)
        ->and(viewMatch($view, 'Final')->first->entryId)->toBe(14)
        ->and(viewMatch($view, 'Final')->second->entryId)->toBeNull()
        ->and(viewMatch($view, 'Final')->second->placeholder)->toBe('Winner of Semifinal 2')
        ->and($view->teams[11]->losses)->toBe(1);
});

it('reads a bracket in the same number of queries for 4 teams or 16', function (): void {
    $catalog = ScoringWorld::catalog();
    $small = viewedBracket(CompetitionFormat::DoubleElimination, [11, 12, 13, 14], catalog: $catalog);
    matchResult($small[0]->id, [11 => 1, 14 => 2]);
    $large = viewedBracket(CompetitionFormat::DoubleElimination, range(21, 36), 8, $catalog);

    foreach (array_slice($large, 0, 8) as $round) {
        matchResult($round->id, [$round->sides[0]->eventEntryId ?? 0 => 1, $round->sides[1]->eventEntryId ?? 0 => 2], eventId: 8);
    }

    DB::enableQueryLog();
    app(BracketView::class)->forEvent(7);
    $fewTeams = count(DB::getQueryLog());

    DB::flushQueryLog();
    $view = app(BracketView::class)->forEvent(8);

    expect(count(DB::getQueryLog()))->toBe($fewTeams)->toBeLessThanOrEqual(4)
        ->and($view->matches)->toHaveCount(31);
});

it('returns an empty bracket for an event without generated rounds', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12]);
    Round::factory()->forEvent(7)->createOne();

    $view = app(BracketView::class)->forEvent(7);

    expect($view->matches)->toBe([])
        ->and($view->isComplete())->toBeFalse();
});
