<?php

declare(strict_types=1);

use App\Features\Judging\Actions\LoginJudgeAction;
use App\Features\Judging\DTOs\LoginJudgeData;
use App\Features\Judging\Exceptions\JudgeLockedOutException;
use App\Features\Judging\Tests\Support\JudgingWorld;
use Carbon\CarbonInterface;
use Database\Factories\EventSessionFactory;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function lifetimeStoredExpiry(string $plainTextToken): ?string
{
    $expiresAt = PersonalAccessToken::findToken($plainTextToken)?->getAttribute('expires_at');

    return $expiresAt instanceof CarbonInterface ? $expiresAt->utc()->toIso8601String() : null;
}

/**
 * @return class-string<Throwable>
 */
function lifetimeFailure(string $handle): string
{
    $exception = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(new LoginJudgeData($handle, '000000')), Throwable::class);

    return $exception::class;
}

it('stores the expiry of a session without an end in UTC so that the server enforces the same instant it reports', function (): void {
    $scene = JudgingWorld::scene(withSession: false);
    EventSessionFactory::new()->forEvent($scene->eventId)->startingAt('2026-12-14 02:00:00')->createOne();
    $seat = $scene->seat();

    $issued = resolve(LoginJudgeAction::class)->execute(new LoginJudgeData($seat->handle, $seat->pin));

    expect($issued->expiresAt->utc()->toIso8601String())->toBe('2026-12-14T21:59:59+00:00');
    expect(lifetimeStoredExpiry($issued->plainTextToken))->toBe('2026-12-14T21:59:59+00:00');
});

it('stores the expiry of an event without any session in UTC', function (): void {
    $scene = JudgingWorld::scene(withSession: false);
    $seat = $scene->seat();

    $issued = resolve(LoginJudgeAction::class)->execute(new LoginJudgeData($seat->handle, $seat->pin));

    expect(lifetimeStoredExpiry($issued->plainTextToken))->toBe('2026-12-14T21:59:59+00:00');
});

it('counts the failures of an unknown handle as long as those of a real handle so that a slow trickle locks both', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    foreach (range(1, 4) as $attempt) {
        lifetimeFailure($seat->handle);
        lifetimeFailure('NOBODY-J9');
    }

    Carbon::setTestNow(Carbon::now()->addMinutes(20));
    JudgingWorld::freezeClock('2026-12-14 06:20:00');

    expect(lifetimeFailure($seat->handle))->toBe(JudgeLockedOutException::class);
    expect(lifetimeFailure('NOBODY-J9'))->toBe(JudgeLockedOutException::class);
});
