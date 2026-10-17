<?php

declare(strict_types=1);

use App\Features\Events\Events\JudgedEventSaved;
use App\Features\Judging\Actions\PurgeJudgingAction;
use App\Features\Judging\Listeners\CreateJudgingSetupForEvent;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Policies\JudgeAssignmentPolicy;
use App\Features\Judging\Policies\JudgePolicy;
use App\Features\Judging\Policies\JudgeScorePolicy;
use App\Features\Judging\Policies\JudgingSetupPolicy;
use App\Features\Judging\Policies\UnlockRequestPolicy;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

it('registers the matching policy for each model of Judging that has an entry point', function (string $model, string $policy): void {
    expect(Gate::getPolicyFor($model) instanceof $policy)->toBeTrue();
})->with([
    'judging setups' => [JudgingSetup::class, JudgingSetupPolicy::class],
    'judges' => [Judge::class, JudgePolicy::class],
    'judge assignments' => [JudgeAssignment::class, JudgeAssignmentPolicy::class],
    'judge scores' => [JudgeScore::class, JudgeScorePolicy::class],
    'unlock requests' => [UnlockRequest::class, UnlockRequestPolicy::class],
]);

it('listens to a judged event being saved with a queued listener', function (): void {
    expect(Event::hasListeners(JudgedEventSaved::class))->toBeTrue();
    expect(new ReflectionClass(CreateJudgingSetupForEvent::class)->implementsInterface(ShouldQueue::class))->toBeTrue();
});

it('registers the purger with its order', function (): void {
    $purgers = [];

    foreach (app()->tagged(RehearsalPurger::class) as $purger) {
        if (is_object($purger)) {
            $purgers[] = $purger::class;
        }
    }

    $attributes = new ReflectionClass(PurgeJudgingAction::class)->getAttributes(PurgeOrder::class);

    expect($purgers)->toContain(PurgeJudgingAction::class);
    expect($attributes)->toHaveCount(1);
    expect($attributes[0]->newInstance()->position)->toBe(16);
});

it('registers the judge routes in the api group', function (string $name, string $method, string $uri): void {
    $route = Route::getRoutes()->getByName($name);

    expect($route)->not->toBeNull();
    expect($route?->uri())->toBe($uri);
    expect($route?->methods())->toContain($method);
    expect($route?->gatherMiddleware())->toContain('api');
})->with([
    'login' => ['api.auth.judge.login', 'POST', 'api/v1/auth/judge/login'],
    'assignments' => ['api.judge.assignments', 'GET', 'api/v1/judge/assignments'],
    'round' => ['api.judge.rounds.show', 'GET', 'api/v1/judge/rounds/{round}'],
    'scores' => ['api.judge.rounds.scores.update', 'PUT', 'api/v1/judge/rounds/{round}/scores'],
    'lock' => ['api.judge.rounds.lock', 'POST', 'api/v1/judge/rounds/{round}/lock'],
    'my scores' => ['api.judge.rounds.my-scores', 'GET', 'api/v1/judge/rounds/{round}/my-scores'],
]);

it('throttles the login and guards every other judge route with a token', function (): void {
    $login = Route::getRoutes()->getByName('api.auth.judge.login');

    expect($login?->gatherMiddleware())->toContain('throttle:sems-login');
    expect($login?->gatherMiddleware())->not->toContain('auth:sanctum');

    foreach (['api.judge.assignments', 'api.judge.rounds.show', 'api.judge.rounds.scores.update', 'api.judge.rounds.lock', 'api.judge.rounds.my-scores'] as $name) {
        expect(Route::getRoutes()->getByName($name)?->gatherMiddleware())->toContain('auth:sanctum');
    }
});

it('throttles reads at the read limit and writes at the write limit', function (): void {
    foreach (['api.judge.assignments', 'api.judge.rounds.show', 'api.judge.rounds.my-scores'] as $name) {
        expect(Route::getRoutes()->getByName($name)?->gatherMiddleware())->toContain('throttle:sems-api-read');
    }

    foreach (['api.judge.rounds.scores.update', 'api.judge.rounds.lock'] as $name) {
        expect(Route::getRoutes()->getByName($name)?->gatherMiddleware())->toContain('throttle:sems-api-write');
    }
});
