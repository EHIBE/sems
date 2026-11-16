<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\DTOs\TieDecisionData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidTieDecisionException;
use App\Features\Standings\Models\TieDecision;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Features\Standings\Support\TiedGroups;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::DECIDE_TIE_ABILITY)]
final readonly class RecordTieDecisionAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private RecomputeStandingsAction $recompute,
        private TiedGroups $tiedGroups,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    /**
     * @return list<StandingsData> The recomputed official and projected standings
     */
    public function execute(ActorData $actor, TieDecisionData $data): array
    {
        $this->authorizer->authorizeTieDecision($actor, $data->editionId);

        $decidedBy = $actor->id ?? throw ForbiddenException::forTieDecision();
        $reason = $this->reason($data->reason);
        $teamIds = $this->teamIds($data);

        /** @var list<StandingsData> $recomputed */
        $recomputed = $this->database->transaction(fn (): array => $this->record($actor, $decidedBy, $data, $reason, $teamIds));

        return $recomputed;
    }

    /**
     * @param  list<int>  $teamIds
     * @return list<StandingsData>
     */
    private function record(ActorData $actor, int $decidedBy, TieDecisionData $data, string $reason, array $teamIds): array
    {
        $this->assertCurrentlyTied($actor, $data->editionId, $teamIds);

        $decision = TieDecision::query()->create([
            'edition_id' => $data->editionId,
            'team_ids' => $teamIds,
            'decided_order' => array_values($data->decidedOrder),
            'decided_by' => $decidedBy,
            'reason' => $reason,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::TieDecided,
            actor: $actor,
            subject: AuditSubject::Standing,
            subjectId: $decision->id,
            editionId: $data->editionId,
            after: [
                'tie_decision_id' => $decision->id,
                'team_ids' => $teamIds,
                'decided_order' => array_values($data->decidedOrder),
            ],
            reason: $reason,
        ));

        return $this->recompute->execute($actor, $data->editionId, StandingView::Official, StandingView::Projected);
    }

    private function reason(string $reason): string
    {
        $trimmed = trim($reason);
        $length = mb_strlen($trimmed);

        if ($length < TieDecisionData::MINIMUM_REASON_LENGTH) {
            throw InvalidTieDecisionException::reasonTooShort(TieDecisionData::MINIMUM_REASON_LENGTH);
        }

        if ($length > TieDecisionData::MAXIMUM_REASON_LENGTH) {
            throw InvalidTieDecisionException::reasonTooLong(TieDecisionData::MAXIMUM_REASON_LENGTH);
        }

        return $trimmed;
    }

    /**
     * @return list<int> The tied teams, sorted
     */
    private function teamIds(TieDecisionData $data): array
    {
        $teamIds = array_values($data->teamIds);

        if (count($teamIds) < 2) {
            throw InvalidTieDecisionException::tooFewTeams();
        }

        sort($teamIds);

        foreach ($teamIds as $index => $teamId) {
            if ($index > 0 && $teamIds[$index - 1] === $teamId) {
                throw InvalidTieDecisionException::duplicateTeam($teamId);
            }
        }

        $decidedOrder = array_values($data->decidedOrder);

        sort($decidedOrder);

        if ($decidedOrder !== $teamIds) {
            throw InvalidTieDecisionException::orderIsNotAPermutation();
        }

        return $teamIds;
    }

    /**
     * @param  list<int>  $teamIds
     */
    private function assertCurrentlyTied(ActorData $actor, int $editionId, array $teamIds): void
    {
        $official = $this->recompute->execute($actor, $editionId, StandingView::Official)[0]
            ?? throw InvalidTieDecisionException::notATiedGroup();

        foreach ($this->tiedGroups->of($official) as $group) {
            if ($group->teamIds === $teamIds) {
                return;
            }
        }

        throw InvalidTieDecisionException::notATiedGroup();
    }
}
