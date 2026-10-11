<?php

declare(strict_types=1);

use App\Features\Judging\Api\Controllers\ListJudgeAssignmentsController;
use App\Features\Judging\Api\Controllers\LockRoundController;
use App\Features\Judging\Api\Controllers\LoginJudgeController;
use App\Features\Judging\Api\Controllers\SaveJudgeScoresController;
use App\Features\Judging\Api\Controllers\ShowJudgeRoundController;
use App\Features\Judging\Api\Controllers\ShowJudgeScoresController;
use App\Features\Judging\Api\Middleware\EnsureJudgeToken;
use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Route;

Route::post('auth/judge/login', LoginJudgeController::class)
    ->middleware('throttle:'.RateLimiters::LOGIN)
    ->name('api.auth.judge.login');

Route::middleware(['auth:sanctum', EnsureJudgeToken::class])->group(function (): void {
    Route::middleware('throttle:'.RateLimiters::API_READ)->group(function (): void {
        Route::get('judge/assignments', ListJudgeAssignmentsController::class)
            ->name('api.judge.assignments');

        Route::get('judge/rounds/{round}', ShowJudgeRoundController::class)
            ->whereNumber('round')
            ->name('api.judge.rounds.show');

        Route::get('judge/rounds/{round}/my-scores', ShowJudgeScoresController::class)
            ->whereNumber('round')
            ->name('api.judge.rounds.my-scores');
    });

    Route::middleware('throttle:'.RateLimiters::API_WRITE)->group(function (): void {
        Route::put('judge/rounds/{round}/scores', SaveJudgeScoresController::class)
            ->whereNumber('round')
            ->name('api.judge.rounds.scores.update');

        Route::post('judge/rounds/{round}/lock', LockRoundController::class)
            ->whereNumber('round')
            ->name('api.judge.rounds.lock');
    });
});
