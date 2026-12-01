<?php

declare(strict_types=1);

use App\Features\Events\Contracts\JudgeScoreGuard;
use App\Features\Judging\Models\Queries\EloquentJudgeScoreGuard;
use Database\Factories\EventFactory;
use Database\Factories\JudgeScoreFactory;
use Database\Factories\RoundFactory;

it('is the implementation bound to the contract', function (): void {
    expect(resolve(JudgeScoreGuard::class))->toBeInstanceOf(EloquentJudgeScoreGuard::class);
});

it('says an event has judge scores only when a round of that event holds one', function (): void {
    $scored = EventFactory::new()->createOne();
    $empty = EventFactory::new()->createOne();
    JudgeScoreFactory::new()->forRound(RoundFactory::new()->state(['event_id' => $scored->id])->createOne()->id)->createOne();
    RoundFactory::new()->state(['event_id' => $empty->id])->createOne();
    $guard = resolve(JudgeScoreGuard::class);

    expect($guard->hasJudgeScores($scored->id))->toBeTrue()
        ->and($guard->hasJudgeScores($empty->id))->toBeFalse();
});
