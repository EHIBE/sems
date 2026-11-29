<?php

declare(strict_types=1);

use App\Features\Judging\Actions\LoginJudgeAction;
use App\Features\Judging\Actions\UnlockJudgeAccountAction;
use App\Features\Judging\DTOs\LoginJudgeData;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidCredentialsException;
use App\Features\Judging\Exceptions\JudgeLockedOutException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\FrozenClock;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Scene;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\EventSessionFactory;
use Database\Factories\RoundFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

function judgingLogin(string $handle, string $pin): LoginJudgeData
{
    return new LoginJudgeData($handle, $pin);
}

/**
 * @return list<string>
 */
function judgingFailures(Scene $scene, string $handle, int $attempts, string $pin = '000000'): array
{
    $kinds = [];

    for ($attempt = 1; $attempt <= $attempts; $attempt++) {
        $exception = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin($handle, $pin)), Throwable::class);
        $kinds[] = $exception::class;
    }

    return $kinds;
}

it('issues a token for the one event whose pin matches, expiring six hours after the last session ends', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    $issued = resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin));

    expect($issued->abilities)->toBe(["judge:event:{$scene->eventId}"]);
    expect($issued->handle)->toBe($seat->handle);
    expect($issued->name)->toBe('Judge 1');
    expect($issued->assignmentId)->toBe($seat->assignmentId);
    expect($issued->expiresAt->utc()->toIso8601String())->toBe('2026-12-14T16:00:00+00:00');

    $token = PersonalAccessToken::findToken($issued->plainTextToken);

    expect($token)->not->toBeNull();
    expect($token?->getAttribute('abilities'))->toBe(["judge:event:{$scene->eventId}"]);
    expect($token?->getAttribute('tokenable_id'))->toBe($seat->judgeId);
    expect($token?->getAttribute('tokenable_type'))->toBe(Judge::class);

    $expiresAt = $token?->getAttribute('expires_at');

    expect($expiresAt instanceof CarbonInterface ? $expiresAt->utc()->toIso8601String() : null)->toBe('2026-12-14T16:00:00+00:00');
});

it('finds the judge whatever the case and the blanks around the handle', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    $issued = resolve(LoginJudgeAction::class)->execute(judgingLogin('  '.mb_strtolower($seat->handle).'  ', $seat->pin));

    expect($issued->handle)->toBe($seat->handle);
});

it('expires the token at the end of the day of a last session without an end, plus six hours', function (): void {
    $scene = JudgingWorld::scene(withSession: false);
    EventSessionFactory::new()->forEvent($scene->eventId)->startingAt('2026-12-13 02:00:00', '2026-12-13 04:00:00')->createOne();
    EventSessionFactory::new()->forEvent($scene->eventId)->startingAt('2026-12-14 02:00:00')->createOne();
    $seat = $scene->seat();

    $issued = resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin));

    expect($issued->expiresAt->utc()->toIso8601String())->toBe('2026-12-14T21:59:59+00:00');
    expect($issued->expiresAt->setTimezone('Asia/Manila')->toIso8601String())->toBe('2026-12-15T05:59:59+08:00');
});

it('uses the latest end over every session, not the session that starts last', function (): void {
    $scene = JudgingWorld::scene(withSession: false);
    EventSessionFactory::new()->forEvent($scene->eventId)->startingAt('2026-12-14 02:00:00', '2026-12-14 12:00:00')->createOne();
    EventSessionFactory::new()->forEvent($scene->eventId)->startingAt('2026-12-14 03:00:00', '2026-12-14 04:00:00')->createOne();
    $seat = $scene->seat();

    $issued = resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin));

    expect($issued->expiresAt->utc()->toIso8601String())->toBe('2026-12-14T18:00:00+00:00');
});

it('counts the rounds of the event, so a round on a later day keeps the token alive until it ends', function (): void {
    $scene = JudgingWorld::scene(withSession: false);
    EventSessionFactory::new()->forEvent($scene->eventId)->startingAt('2026-12-14 02:00:00', '2026-12-14 04:00:00')->createOne();
    RoundFactory::new()->forEvent($scene->eventId)->inSequence(9)
        ->scheduled(new CarbonImmutable('2026-12-16 02:00:00'), new CarbonImmutable('2026-12-16 05:00:00'))->createOne();
    $seat = $scene->seat();

    $issued = resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin));

    expect($issued->expiresAt->utc()->toIso8601String())->toBe('2026-12-16T11:00:00+00:00');
});

it('expires the token at the end of the login day plus six hours when the event has no session', function (): void {
    $scene = JudgingWorld::scene(withSession: false);
    $seat = $scene->seat();

    $issued = resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin));

    expect($issued->expiresAt->utc()->toIso8601String())->toBe('2026-12-14T21:59:59+00:00');
});

it('refuses a correct pin for an event that ended more than six hours ago with the sign-in window closed problem', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingWorld::freezeClock('2026-12-14 16:00:01');

    $exception = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin)), ForbiddenException::class);

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    expect($exception->problemDetail())->toBe(ForbiddenException::SIGN_IN_WINDOW_CLOSED);
    expect(PersonalAccessToken::query()->count())->toBe(0);
});

it('never counts a correct pin for an ended event toward the lockout and audits it as an expired assignment', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingWorld::freezeClock('2026-12-14 16:00:01');

    $kinds = judgingFailures($scene, $seat->handle, 6, $seat->pin);
    $wrong = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, '999999')), InvalidCredentialsException::class);

    expect($kinds)->toBe(array_fill(0, 6, ForbiddenException::class));
    expect($wrong->problemDetail())->toBe('The credentials are invalid.');

    $judge = Judge::query()->findOrFail($seat->judgeId);

    expect($judge->failed_attempts)->toBe(1);
    expect($judge->locked_until)->toBeNull();
    expect(AuditRows::count('judge.lockout'))->toBe(0);
    expect(array_column(AuditRows::all('auth.login_failed'), 'reason'))->toBe([...array_fill(0, 6, 'assignment_expired'), 'wrong_pin']);
});

it('answers a wrong pin and an unknown handle with the same error and counts the failure of a real handle', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    $wrong = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, '999999')), InvalidCredentialsException::class);
    $unknown = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin('NOBODY-J9', '999999')), InvalidCredentialsException::class);

    expect($wrong->problemType())->toBe(ProblemType::Unauthenticated);
    expect($wrong->problemDetail())->toBe($unknown->problemDetail());
    expect($wrong->problemExtensions())->toBe($unknown->problemExtensions());
    expect($wrong->problemDetail())->toBe('The credentials are invalid.');
    expect(Judge::query()->findOrFail($seat->judgeId)->failed_attempts)->toBe(1);
    expect(PersonalAccessToken::query()->count())->toBe(0);

    $rows = AuditRows::all('auth.login_failed');

    expect(array_column($rows, 'reason'))->toBe(['wrong_pin', 'unknown_handle']);
    expect($rows[0]['actor_type'])->toBe('system');
    expect($rows[0]['subject_type'])->toBe('judge');
    expect($rows[0]['subject_id'])->toBe($seat->judgeId);
    expect($rows[1]['subject_type'])->toBeNull();
});

it('never writes a pin to the audit log', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    judgingFailures($scene, $seat->handle, 5, '424242');
    judgingFailures($scene, 'NOBODY-J9', 5, '737373');

    $log = json_encode(DB::table('audit_log')->get(), JSON_THROW_ON_ERROR);

    expect($log)->not->toContain('424242');
    expect($log)->not->toContain('737373');
    expect($log)->not->toContain($seat->pin);
});

it('locks a real handle for fifteen minutes after five consecutive failures and audits the lockout once', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    $kinds = judgingFailures($scene, $seat->handle, 5);

    expect($kinds)->toBe([
        InvalidCredentialsException::class,
        InvalidCredentialsException::class,
        InvalidCredentialsException::class,
        InvalidCredentialsException::class,
        JudgeLockedOutException::class,
    ]);

    $judge = Judge::query()->findOrFail($seat->judgeId);

    expect($judge->failed_attempts)->toBe(5);
    expect($judge->locked_until?->toIso8601String())->toBe('2026-12-14T06:15:00+00:00');

    $lockouts = AuditRows::all('judge.lockout');

    expect($lockouts)->toHaveCount(1);
    expect($lockouts[0]['subject_id'])->toBe($seat->judgeId);
    expect($lockouts[0]['after'])->toBe(['handle' => $seat->handle]);
});

it('answers a locked handle with a 429 and the seconds left even for the correct pin, without counting more failures', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    judgingFailures($scene, $seat->handle, 5);
    JudgingWorld::freezeClock('2026-12-14 06:05:00');

    $exception = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin)), JudgeLockedOutException::class);

    expect($exception->getStatusCode())->toBe(429);
    expect($exception->getHeaders()['Retry-After'])->toBe('600');
    expect(Judge::query()->findOrFail($seat->judgeId)->failed_attempts)->toBe(5);
    expect(AuditRows::count('judge.lockout'))->toBe(1);
    expect(PersonalAccessToken::query()->count())->toBe(0);
});

it('locks an unknown handle the same way and answers with the same 429', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $real = judgingFailures($scene, $seat->handle, 5);
    $unknown = judgingFailures($scene, 'NOBODY-J9', 5);

    expect($unknown)->toBe($real);

    $realLocked = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, '000000')), JudgeLockedOutException::class);
    $unknownLocked = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin('NOBODY-J9', '000000')), JudgeLockedOutException::class);

    expect($unknownLocked->getStatusCode())->toBe($realLocked->getStatusCode());
    expect($unknownLocked->getMessage())->toBe($realLocked->getMessage());
    /** @var numeric-string $retryAfter */
    $retryAfter = $unknownLocked->getHeaders()['Retry-After'];

    expect((int) $retryAfter)->toBeBetween(898, 900);
    expect($realLocked->getHeaders()['Retry-After'])->toBe('900');
    expect(AuditRows::count('judge.lockout'))->toBe(2);
});

it('lets the correct pin in again once the lock has expired and resets the counter', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    judgingFailures($scene, $seat->handle, 5);
    JudgingWorld::freezeClock('2026-12-14 06:15:01');

    $issued = resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin));

    expect($issued->handle)->toBe($seat->handle);

    $judge = Judge::query()->findOrFail($seat->judgeId);

    expect($judge->failed_attempts)->toBe(0);
    expect($judge->locked_until)->toBeNull();
});

it('starts counting again after the lock expired and a wrong pin', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    judgingFailures($scene, $seat->handle, 5);
    JudgingWorld::freezeClock('2026-12-14 06:15:01');

    judgingFailures($scene, $seat->handle, 1);

    $judge = Judge::query()->findOrFail($seat->judgeId);

    expect($judge->failed_attempts)->toBe(1);
    expect($judge->locked_until)->toBeNull();
});

it('resets the failure counter on a successful login so that failures must be consecutive', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    judgingFailures($scene, $seat->handle, 4);
    resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin));

    expect(Judge::query()->findOrFail($seat->judgeId)->failed_attempts)->toBe(0);
    expect(judgingFailures($scene, $seat->handle, 4))->toBe(array_fill(0, 4, InvalidCredentialsException::class));
    expect(Judge::query()->findOrFail($seat->judgeId)->locked_until)->toBeNull();
});

it('lets SSG or JPG unlock a locked handle at once', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    judgingFailures($scene, $seat->handle, 5);

    resolve(UnlockJudgeAccountAction::class)->execute(JudgingWorld::organizer(), $seat->judgeId);

    expect(resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin))->handle)->toBe($seat->handle);
});

it('refuses a removed assignment like a wrong pin', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgeAssignment::query()->whereKey($seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin($seat->handle, $seat->pin)), InvalidCredentialsException::class);

    expect(Judge::query()->findOrFail($seat->judgeId)->failed_attempts)->toBe(1);
});

it('logs a judge of two events in once per event with the pin of each', function (): void {
    $first = JudgingWorld::scene(judges: 1);
    $second = JudgingWorld::scene(judges: 0, handlePrefix: 'SEC');
    $judgeId = $first->seat()->judgeId;
    DB::table('judge_assignments')->insert([
        'judging_setup_id' => $second->setupId,
        'judge_id' => $judgeId,
        'pin_hash' => Hash::make('654321'),
        'pin_issued_at' => '2026-12-01 00:00:00',
        'created_at' => '2026-12-01 00:00:00',
        'updated_at' => '2026-12-01 00:00:00',
    ]);
    $handle = $first->seat()->handle;

    $one = resolve(LoginJudgeAction::class)->execute(judgingLogin($handle, $first->seat()->pin));
    $two = resolve(LoginJudgeAction::class)->execute(judgingLogin($handle, '654321'));

    expect($one->abilities)->toBe(["judge:event:{$first->eventId}"]);
    expect($two->abilities)->toBe(["judge:event:{$second->eventId}"]);
    expect(PersonalAccessToken::query()->count())->toBe(2);
});

it('treats an empty handle as an unknown one', function (): void {
    JudgingWorld::scene();

    $exception = Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(judgingLogin('   ', '123456')), InvalidCredentialsException::class);

    expect($exception->problemType())->toBe(ProblemType::Unauthenticated);
});

it('keeps the clock in the lock and does not read the system time', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $clock = new FrozenClock(CarbonImmutable::parse('2030-01-01 00:00:00', 'UTC'));
    app()->instance(Clock::class, $clock);

    judgingFailures($scene, $seat->handle, 5);

    expect(Judge::query()->findOrFail($seat->judgeId)->locked_until?->toIso8601String())->toBe('2030-01-01T00:15:00+00:00');
});
