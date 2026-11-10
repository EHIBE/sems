<?php

declare(strict_types=1);

use App\Features\Judging\Support\ProgressBoard;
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
