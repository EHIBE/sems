<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidAwardException;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\AdditionRules;
use App\Features\Standings\Support\AwardRules;
use App\Features\Standings\Support\DeliberationRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::ASSIGN_AWARD_WINNER_ABILITY)]
final readonly class RemoveAwardWinnerAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private AwardRules $rules,
        private AdditionRules $additions,
        private DeliberationRules $deliberations,
        private RemoveAdditionAction $removeAddition,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, int $editionId, int $winnerId, string $reason): AwardWinner
    {
        $this->authorizer->authorizeAwardWinner($actor, $editionId);

        $removedBy = $actor->id ?? throw ForbiddenException::forAwardWinner();
        $trimmed = $this->additions->reason($reason);

        /** @var AwardWinner $winner */
        $winner = $this->database->transaction(fn (): AwardWinner => $this->remove($actor, $removedBy, $editionId, $winnerId, $trimmed));

        return $winner;
    }

    private function remove(ActorData $actor, int $removedBy, int $editionId, int $winnerId, string $reason): AwardWinner
    {
        $this->deliberations->assertActiveEdition($editionId);
        $this->rules->lockedDeliberation($editionId);

        $winner = AwardWinner::query()
            ->whereIn('award_id', Award::query()->select('id')->where('edition_id', $editionId))
            ->whereNull('removed_at')
            ->lockForUpdate()
            ->find($winnerId);

        if (! $winner instanceof AwardWinner) {
            throw InvalidAwardException::winnerNotFound($winnerId);
        }

        $winner->update([
            'removed_at' => $this->clock->now(),
            'removed_by' => $removedBy,
            'removal_reason' => $reason,
            'active_key' => null,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AwardWinnerRemoved,
            actor: $actor,
            subject: AuditSubject::AwardWinner,
            subjectId: $winner->id,
            editionId: $editionId,
            before: [
                'award_id' => $winner->award_id,
                'team_id' => $winner->team_id,
                'winner_names' => $winner->winner_names,
                'awarded_on' => $winner->awarded_on->toDateString(),
                'addition_id' => $winner->addition_id,
                'active' => true,
            ],
            after: ['active' => false],
            reason: $reason,
        ));

        if ($winner->addition_id !== null) {
            $this->removeAddition->execute($actor, $editionId, $winner->addition_id, $reason);
        }

        return $winner;
    }
}
