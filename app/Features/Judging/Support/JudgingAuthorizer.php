<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Policies\JudgingAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class JudgingAuthorizer
{
    private const array PHRASES = [
        JudgingAccess::MANAGE_SETUP_ABILITY => 'manage the judging setup',
        JudgingAccess::REQUEST_UNLOCK_ABILITY => 'request an unlock',
        JudgingAccess::UNLOCK_ABILITY => 'unlock a judge',
        JudgingAccess::ENTER_SCORES_ABILITY => 'enter scores for a judge',
        JudgingAccess::ANSWER_REQUEST_ABILITY => 'answer an unlock request',
        JudgingAccess::SCORE_ABILITY => 'score a round',
        JudgingAccess::TABULATE_ABILITY => 'tabulate a round',
        JudgingAccess::CREATE_SETUP_ABILITY => 'create a judging setup',
    ];

    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function authorize(
        ActorData $actor,
        string $gateAbility,
        string $ability,
        AuditSubject $subject = AuditSubject::JudgingSetup,
        ?int $subjectId = null,
        ?int $editionId = null,
    ): void {
        if ($this->gate->forUser($actor)->allows($gateAbility, JudgingSetup::class)) {
            return;
        }

        $this->deny($actor, $ability, $subject, $subjectId, $editionId);

        throw ForbiddenException::to(self::PHRASES[$ability] ?? 'do this');
    }

    public function deny(ActorData $actor, string $reason, AuditSubject $subject, ?int $subjectId, ?int $editionId): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: $subject,
            subjectId: $subjectId,
            editionId: $editionId,
            reason: $reason,
        ));
    }
}
