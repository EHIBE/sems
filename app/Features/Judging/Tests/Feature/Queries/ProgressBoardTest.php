<?php

declare(strict_types=1);

use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Support\ProgressBoard;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Submissions\Tests\Support\QueryCounter;

it('reads the progress of many judged events with the same number of queries as one', function (): void {
    JudgingWorld::scene(judges: 1, handlePrefix: 'AAA');
    resolve(ProgressBoard::class)->rows();
    $one = QueryCounter::during(static fn (): array => resolve(ProgressBoard::class)->rows());

    foreach (range(1, 6) as $number) {
        JudgingWorld::scene(judges: 1, rounds: 2, handlePrefix: 'B'.$number.'X');
    }

    $rows = resolve(ProgressBoard::class)->rows();
    $seven = QueryCounter::during(static fn (): array => resolve(ProgressBoard::class)->rows());

    expect($rows)->toHaveCount(13);
    expect($seven)->toBe($one);
    expect($seven)->toBeLessThanOrEqual(10);
});

it('marks the highest and the lowest judge total of each entry as dropped under the trimmed mean only', function (): void {
    $scene = JudgingWorld::scene(method: JudgeMethod::TrimmedMean);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);

    $breakdown = resolve(ProgressBoard::class)->breakdown($scene->eventId, $scene->roundId());
    $first = $breakdown?->dropped[$scene->entryIds[0]] ?? [];
    $kept = array_values(array_diff(array_map(static fn ($judge): int => $judge->assignmentId, $breakdown->judges ?? []), $first));

    expect($first)->toHaveCount(2);
    expect($breakdown?->isDropped($first[0], $scene->entryIds[0]))->toBeTrue();
    expect($breakdown?->isDropped($kept[0], $scene->entryIds[0]))->toBeFalse();

    $average = JudgingWorld::scene(handlePrefix: 'AVG');
    JudgingFlow::everyoneLocks($average, $average->roundId(), [9000, 8000, 7000]);

    expect(resolve(ProgressBoard::class)->breakdown($average->eventId, $average->roundId())?->dropped)->toBe([]);
});
