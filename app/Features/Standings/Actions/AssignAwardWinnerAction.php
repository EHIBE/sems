<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\AwardWinnerData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidAwardException;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\AdditionRules;
use App\Features\Standings\Support\AwardPlaces;
use App\Features\Standings\Support\AwardRules;
use App\Features\Standings\Support\DeliberationRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::ASSIGN_AWARD_WINNER_ABILITY)]
final readonly class AssignAwardWinnerAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private AwardRules $rules,
        private AdditionRules $additions,
        private DeliberationRules $deliberations,
        private RecordAdditionAction $recordAddition,
        private RecomputeStandingsAction $recompute,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, AwardWinnerData $data): AwardWinner
    {
        $this->authorizer->authorizeAwardWinner($actor, $data->editionId);

        $recordedBy = $actor->id ?? throw ForbiddenException::forAwardWinner();
        $winnerNames = $this->rules->winnerNames($data->winnerNames);

        /** @var AwardWinner $winner */
        $winner = $this->database->transaction(fn (): AwardWinner => $this->assign($actor, $recordedBy, $data, $winnerNames));

        return $winner;
    }

    /**
     * @param  list<string>  $winnerNames
     */
    private function assign(ActorData $actor, int $recordedBy, AwardWinnerData $data, array $winnerNames): AwardWinner
    {
        $this->deliberations->assertActiveEdition($data->editionId);

        $deliberation = $this->rules->lockedDeliberation($data->editionId);
        $award = $this->rules->lockedOpenAward($data->editionId, $data->awardId);

        $points = $award->pointsForPlace($data->place);

        if ($points === null) {
            throw InvalidAwardException::placeNotOffered($award->title, $data->place);
        }

        $active = AwardWinner::query()->where('award_id', $award->id)->whereNull('removed_at')->get(['id', 'team_id', 'place']);

        if ($active->contains('place', $data->place)) {
            throw InvalidAwardException::alreadyHasWinner($award->title);
        }

        if ($active->contains('team_id', $data->teamId)) {
            throw InvalidAwardException::teamAlreadyPlaced($award->title);
        }

        $this->additions->assertTeams($actor, $data->editionId, [$data->teamId], $award->event_id);

        $awardedOn = $this->rules->awardedOn($data->editionId);

        $winner = $this->rules->createWinner([
            'award_id' => $award->id,
            'team_id' => $data->teamId,
            'place' => $data->place,
            'deliberation_id' => $deliberation->id,
            'addition_id' => $this->addition($actor, $data, $award, $points, $awardedOn),
            'winner_names' => $winnerNames,
            'awarded_on' => $awardedOn,
            'recorded_by' => $recordedBy,
            'active_key' => $award->id,
        ], $award->title);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AwardWinnerAssigned,
            actor: $actor,
            subject: AuditSubject::AwardWinner,
            subjectId: $winner->id,
            editionId: $data->editionId,
            after: [
                'award_id' => $award->id,
                'event_id' => $award->event_id,
                'team_id' => $data->teamId,
                'winner_names' => $winnerNames,
                'points_tenths' => $points,
                'awarded_on' => $awardedOn,
                ...($award->placeCount() > 1 ? ['place' => $data->place] : []),
            ],
            reason: $award->title,
        ));

        if ($winner->addition_id !== null) {
            $this->recompute->execute($actor, $data->editionId, StandingView::Official, StandingView::Projected);
        }

        return $winner;
    }

    private function addition(ActorData $actor, AwardWinnerData $data, Award $award, int $points, string $awardedOn): ?int
    {
        if ($points === 0) {
            return null;
        }

        $isRanked = $award->placeCount() > 1;

        return $this->recordAddition->execute($actor, new AdditionData(
            editionId: $data->editionId,
            teamId: $data->teamId,
            pointsTenths: $points,
            title: $isRanked ? $award->title.' - '.AwardPlaces::ordinal($data->place).' place' : $award->title,
            awardedOn: $awardedOn,
            eventId: $award->event_id,
            place: $isRanked ? $data->place : null,
        ))->id;
    }
}
