<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::MANAGE_SETUP_ABILITY)]
final readonly class UnlockJudgeAccountAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    /**
     * @return bool Whether a lockout or a failure count was cleared
     */
    public function execute(ActorData $actor, int $judgeId): bool
    {
        $this->authorizer->authorize($actor, 'manageSetup', JudgingAccess::MANAGE_SETUP_ABILITY, AuditSubject::Judge, $judgeId);

        /** @var bool $cleared */
        $cleared = $this->database->transaction(fn (): bool => $this->unlock($actor, $judgeId));

        return $cleared;
    }

    private function unlock(ActorData $actor, int $judgeId): bool
    {
        $judge = Judge::query()->lockForUpdate()->find($judgeId) ?? throw NotFoundException::for('judge');

        if ($judge->failed_attempts === 0 && $judge->locked_until === null) {
            return false;
        }

        $before = [
            'failed_attempts' => $judge->failed_attempts,
            'locked_until' => $judge->locked_until?->utc()->toIso8601String(),
        ];

        $judge->failed_attempts = 0;
        $judge->locked_until = null;
        $judge->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AccountUpdated,
            actor: $actor,
            subject: AuditSubject::Judge,
            subjectId: $judge->id,
            before: $before,
            after: ['failed_attempts' => 0, 'locked_until' => null, 'handle' => $judge->handle],
            reason: 'PIN lockout cleared',
        ));

        return true;
    }
}
