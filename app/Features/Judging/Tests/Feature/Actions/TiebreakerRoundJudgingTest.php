<?php

declare(strict_types=1);

use App\Features\Judging\Actions\ShowJudgeRoundAction;
use App\Features\Judging\DTOs\JudgeScoresData;
use App\Features\Judging\DTOs\RoundEntryData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\Exceptions\InvalidScoresException;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Scene;
use App\Features\Scoring\Actions\AddTiebreakerRoundAction;
use App\Features\Submissions\Enums\VersionState;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

/**
 * @param  array<int, int>  $valueByEntry  Entry id to the thousandths every criterion gets
 * @return list<ScoreInputData>
 */
function tiebreakerScores(Scene $scene, array $valueByEntry): array
{
    $scores = [];

    foreach ($valueByEntry as $entryId => $value) {
        foreach ($scene->criterionIds as $criterionId) {
            $scores[] = new ScoreInputData($entryId, $criterionId, $value);
        }
    }

    return $scores;
}

it('shows the judges only the tied entries and tabulates the tiebreaker as its own round', function (): void {
    $scene = JudgingWorld::scene(judges: 2, entries: 4);
    [$first, $second, $third] = $scene->entryIds;
    $round = resolve(AddTiebreakerRoundAction::class)->execute(JudgingWorld::tabulator(), $scene->eventId, [$third, $second]);

    $shown = resolve(ShowJudgeRoundAction::class)->execute($scene->seat()->actor(), $scene->seat()->context(), $round->id);

    expect(array_map(static fn (RoundEntryData $entry): int => $entry->id, $shown->entries))->toBe([$third, $second]);

    foreach ($scene->seats as $seat) {
        JudgingFlow::save($seat, $round->id, tiebreakerScores($scene, [$third => 7000, $second => 9000]));
        JudgingFlow::lock($seat, $round->id);
    }

    $version = JudgingFlow::versions($scene, $round->id)[0];
    $lines = [];

    foreach ($version->entries as $entry) {
        $lines[$entry->eventEntryId] = $entry->rank;
    }

    expect($version->roundId)->toBe($round->id)
        ->and($version->state)->toBe(VersionState::Submitted)
        ->and($lines)->toBe([$second => 1, $third => 2])
        ->and(JudgingFlow::versions($scene))->toBe([])
        ->and($first)->not->toBeIn(array_keys($lines));
});

it('refuses scores for an entry that is not in the tiebreaker', function (): void {
    $scene = JudgingWorld::scene(judges: 1, entries: 3);
    [$first, $second, $third] = $scene->entryIds;
    $round = resolve(AddTiebreakerRoundAction::class)->execute(JudgingWorld::tabulator(), $scene->eventId, [$second, $third]);

    expect(fn (): JudgeScoresData => JudgingFlow::save($scene->seat(), $round->id, tiebreakerScores($scene, [$first => 8000, $second => 8000, $third => 8000])))
        ->toThrow(InvalidScoresException::class);
});
