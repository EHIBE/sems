<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\ForbiddenException;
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
final readonly class RecordAdditionAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private AdditionRules $rules,
        private RecomputeStandingsAction $recompute,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, AdditionData $data): Addition
    {
        $this->authorizer->authorizeAward($actor, $data->editionId);

        $recordedBy = $actor->id ?? throw ForbiddenException::forAward();
        $title = $this->rules->title($data->title);
        $note = $this->rules->note($data->note);

        $this->rules->assertPoints($data->pointsTenths);
        $this->rules->assertPlace($data->place);

        /** @var Addition $addition */
        $addition = $this->database->transaction(fn (): Addition => $this->record($actor, $recordedBy, $data, $title, $note));

        return $addition;
    }

    private function record(ActorData $actor, int $recordedBy, AdditionData $data, string $title, ?string $note): Addition
    {
        $this->rules->assertOpen($data->editionId);
        $this->rules->assertDay($data->editionId, $data->awardedOn);
        $this->rules->assertTeams($actor, $data->editionId, [$data->teamId], $data->eventId);

        $activeKey = Addition::activeKey($data->editionId, $data->teamId, $data->awardedOn, $title);

        $this->rules->assertNoActiveDuplicate([$activeKey]);

        $addition = $this->rules->create([
            'edition_id' => $data->editionId,
            'team_id' => $data->teamId,
            'event_id' => $data->eventId,
            'deduction_report_id' => $data->deductionReportId,
            'points_tenths' => $data->pointsTenths,
            'title' => $title,
            'awarded_on' => $data->awardedOn,
            'place' => $data->place,
            'note' => $note,
            'recorded_by' => $recordedBy,
            'active_key' => $activeKey,
        ], $data->teamId, $data->awardedOn);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AdditionRecorded,
            actor: $actor,
            subject: AuditSubject::Addition,
            subjectId: $addition->id,
            editionId: $data->editionId,
            after: [
                'team_id' => $data->teamId,
                'event_id' => $data->eventId,
                'awarded_on' => $data->awardedOn,
                'place' => $data->place,
                'points_tenths' => $data->pointsTenths,
                ...($data->deductionReportId === null ? [] : ['deduction_report_id' => $data->deductionReportId]),
            ],
            reason: $title,
        ));

        $this->recompute->execute($actor, $data->editionId, StandingView::Official, StandingView::Projected);

        return $addition;
    }
}
