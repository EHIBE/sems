<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\AdditionRankingData;
use App\Features\Standings\DTOs\AdditionRankingRowData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidAdditionException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\AdditionRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::AWARD_ABILITY)]
final readonly class RecordAdditionRankingAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private AdditionRules $rules,
        private RecomputeStandingsAction $recompute,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    /**
     * @return list<Addition> One addition per ranked team, in the order given
     */
    public function execute(ActorData $actor, AdditionRankingData $data): array
    {
        $this->authorizer->authorizeAward($actor, $data->editionId);

        $recordedBy = $actor->id ?? throw ForbiddenException::forAward();
        $title = $this->rules->title($data->title);

        $this->assertRows($data->rows);

        /** @var list<Addition> $additions */
        $additions = $this->database->transaction(fn (): array => $this->record($actor, $recordedBy, $data, $title));

        return $additions;
    }

    /**
     * @param  list<AdditionRankingRowData>  $rows
     */
    private function assertRows(array $rows): void
    {
        if ($rows === []) {
            throw InvalidAdditionException::emptyRanking();
        }

        $seen = [];

        foreach ($rows as $row) {
            if (isset($seen[$row->teamId])) {
                throw InvalidAdditionException::teamRankedTwice($row->teamId);
            }

            $seen[$row->teamId] = true;

            $this->rules->assertPoints($row->pointsTenths);
            $this->rules->assertPlace($row->place);
        }
    }

    /**
     * @return list<Addition>
     */
    private function record(ActorData $actor, int $recordedBy, AdditionRankingData $data, string $title): array
    {
        $this->rules->assertOpen($data->editionId);
        $this->rules->assertDay($data->editionId, $data->awardedOn);
        $this->rules->assertTeams($actor, $data->editionId, array_map(static fn (AdditionRankingRowData $row): int => $row->teamId, $data->rows));
        $this->rules->assertNoActiveDuplicate(array_map(
            static fn (AdditionRankingRowData $row): string => Addition::activeKey($data->editionId, $row->teamId, $data->awardedOn, $title),
            $data->rows,
        ));

        $additions = array_map(fn (AdditionRankingRowData $row): Addition => $this->recordRow($actor, $recordedBy, $data, $title, $row), $data->rows);

        $this->recompute->execute($actor, $data->editionId, StandingView::Official, StandingView::Projected);

        return $additions;
    }

    private function recordRow(ActorData $actor, int $recordedBy, AdditionRankingData $data, string $title, AdditionRankingRowData $row): Addition
    {
        $addition = $this->rules->create([
            'edition_id' => $data->editionId,
            'team_id' => $row->teamId,
            'points_tenths' => $row->pointsTenths,
            'title' => $title,
            'awarded_on' => $data->awardedOn,
            'place' => $row->place,
            'recorded_by' => $recordedBy,
            'active_key' => Addition::activeKey($data->editionId, $row->teamId, $data->awardedOn, $title),
        ], $row->teamId, $data->awardedOn);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AdditionRecorded,
            actor: $actor,
            subject: AuditSubject::Addition,
            subjectId: $addition->id,
            editionId: $data->editionId,
            after: [
                'team_id' => $row->teamId,
                'event_id' => null,
                'awarded_on' => $data->awardedOn,
                'place' => $row->place,
                'points_tenths' => $row->pointsTenths,
            ],
            reason: $title,
        ));

        return $addition;
    }
}
