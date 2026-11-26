<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Judging\DTOs\IssuedJudgeTokenData;
use App\Features\Judging\DTOs\LoginJudgeData;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidCredentialsException;
use App\Features\Judging\Exceptions\JudgeLockedOutException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\TokenExpiry;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\TokenAbilities;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;

final readonly class LoginJudgeAction
{
    public const int MAX_FAILURES = 5;

    public const int LOCK_SECONDS = 900;

    private const int FAILURE_MEMORY_SECONDS = 2_592_000;

    private const int HANDLE_LOG_LENGTH = 64;

    public function __construct(
        private Hasher $hasher,
        private RateLimiter $limiter,
        private TokenExpiry $expiry,
        private AuditRecorder $audit,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(LoginJudgeData $data): IssuedJudgeTokenData
    {
        $handle = mb_strtoupper(trim($data->handle));
        $judge = $handle === '' ? null : Judge::query()->where('handle', $handle)->first();

        /** @var IssuedJudgeTokenData|ForbiddenException|InvalidCredentialsException|JudgeLockedOutException $outcome */
        $outcome = $this->database->transaction(
            fn (): IssuedJudgeTokenData|ForbiddenException|InvalidCredentialsException|JudgeLockedOutException => $judge instanceof Judge
                ? $this->attempt($judge->id, $data->pin)
                : $this->attemptUnknown($handle, $data->pin),
        );

        if ($outcome instanceof IssuedJudgeTokenData) {
            return $outcome;
        }

        throw $outcome;
    }

    private function attempt(int $judgeId, string $pin): IssuedJudgeTokenData|ForbiddenException|InvalidCredentialsException|JudgeLockedOutException
    {
        $judge = Judge::query()->lockForUpdate()->findOrFail($judgeId);
        $now = $this->clock->now();

        if ($judge->isLockedOut($now) && $judge->locked_until instanceof CarbonImmutable) {
            return JudgeLockedOutException::retryAfter($judge->locked_until->getTimestamp() - $now->getTimestamp());
        }

        if ($judge->locked_until !== null) {
            $judge->failed_attempts = 0;
            $judge->locked_until = null;
        }

        $match = $this->matchingEvent($judge, $pin, $now);

        if ($match === null) {
            return $this->fail($judge, $now);
        }

        if (! $match['expires_at']->greaterThan($now)) {
            $judge->save();
            $this->recordFailure($judge, 'assignment_expired');

            return ForbiddenException::signInWindowClosed();
        }

        $judge->failed_attempts = 0;
        $judge->locked_until = null;
        $judge->save();

        $ability = TokenAbilities::judgeEvent($match['event_id']);
        $token = $judge->createToken('judge-pwa', [$ability], $match['expires_at']);

        return new IssuedJudgeTokenData($token->plainTextToken, $match['expires_at'], [$ability], $judge->handle, $judge->name, $match['assignment_id']);
    }

    /**
     * @return array{event_id: int, assignment_id: int, expires_at: CarbonImmutable}|null
     */
    private function matchingEvent(Judge $judge, string $pin, CarbonImmutable $now): ?array
    {
        $assignments = JudgeAssignment::query()
            ->where('judge_id', $judge->id)
            ->whereNull('removed_at')
            ->orderBy('id')
            ->get(['id', 'judging_setup_id', 'judge_id', 'pin_hash', 'removed_at']);

        if ($assignments->isEmpty()) {
            $this->hasher->make($pin);

            return null;
        }

        $eventIds = JudgingSetup::query()
            ->whereIn('id', $assignments->map(static fn (JudgeAssignment $assignment): int => $assignment->judging_setup_id)->all())
            ->get(['id', 'event_id'])
            ->mapWithKeys(static fn (JudgingSetup $setup): array => [$setup->id => $setup->event_id])
            ->all();

        $expired = null;

        foreach ($assignments as $assignment) {
            $eventId = $eventIds[$assignment->judging_setup_id] ?? null;

            if ($eventId === null || ! $this->hasher->check($pin, $assignment->pin_hash)) {
                continue;
            }

            $match = ['event_id' => $eventId, 'assignment_id' => $assignment->id, 'expires_at' => $this->expiry->forEvent($eventId)];

            if ($match['expires_at']->greaterThan($now)) {
                return $match;
            }

            $expired ??= $match;
        }

        return $expired;
    }

    private function fail(Judge $judge, CarbonImmutable $now): InvalidCredentialsException|JudgeLockedOutException
    {
        $judge->failed_attempts++;

        $this->recordFailure($judge, 'wrong_pin');

        if ($judge->failed_attempts < self::MAX_FAILURES) {
            $judge->save();

            return new InvalidCredentialsException;
        }

        $judge->locked_until = $now->addSeconds(self::LOCK_SECONDS);
        $judge->save();

        $this->recordLockout($judge->id, $judge->handle);

        return JudgeLockedOutException::retryAfter(self::LOCK_SECONDS);
    }

    private function recordFailure(Judge $judge, string $reason): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthLoginFailed,
            actor: ActorData::system(),
            subject: AuditSubject::Judge,
            subjectId: $judge->id,
            after: ['handle' => $judge->handle],
            reason: $reason,
        ));
    }

    private function attemptUnknown(string $handle, string $pin): InvalidCredentialsException|JudgeLockedOutException
    {
        $key = sha1($handle);
        $failureKey = "judge-login:failures:{$key}";
        $lockKey = "judge-login:lock:{$key}";

        if ($this->limiter->tooManyAttempts($lockKey, 1)) {
            return JudgeLockedOutException::retryAfter($this->limiter->availableIn($lockKey));
        }

        $this->hasher->make($pin);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthLoginFailed,
            actor: ActorData::system(),
            after: ['handle' => mb_substr($handle, 0, self::HANDLE_LOG_LENGTH)],
            reason: 'unknown_handle',
        ));

        if ($this->limiter->hit($failureKey, self::FAILURE_MEMORY_SECONDS) < self::MAX_FAILURES) {
            return new InvalidCredentialsException;
        }

        $this->limiter->clear($failureKey);
        $this->limiter->hit($lockKey, self::LOCK_SECONDS);

        $this->recordLockout(null, mb_substr($handle, 0, self::HANDLE_LOG_LENGTH));

        return JudgeLockedOutException::retryAfter(self::LOCK_SECONDS);
    }

    private function recordLockout(?int $judgeId, string $handle): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgeLockout,
            actor: ActorData::system(),
            subject: $judgeId === null ? null : AuditSubject::Judge,
            subjectId: $judgeId,
            after: ['handle' => $handle],
            reason: 'consecutive_pin_failures',
        ));
    }
}
