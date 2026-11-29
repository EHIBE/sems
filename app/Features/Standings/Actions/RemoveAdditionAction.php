<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidAdditionException;
use App\Features\Standings\Exceptions\InvalidAwardException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\AdditionRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::AWARD_ABILITY)]
final readonly class RemoveAdditionAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private AdditionRules $rules,
        private RecomputeStandingsAction $recompute,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, int $editionId, int $additionId, string $reason): Addition
    {
        $this->authorizer->authorizeAward($actor, $editionId);

        $removedBy = $actor->id ?? throw ForbiddenException::forAward();
        $trimmed = $this->rules->reason($reason);

        /** @var Addition $addition */
        $addition = $this->database->transaction(fn (): Addition => $this->remove($actor, $removedBy, $editionId, $additionId, $trimmed));

        return $addition;
    }

    private function remove(ActorData $actor, int $removedBy, int $editionId, int $additionId, string $reason): Addition
    {
        $this->rules->assertOpen($editionId);

        $addition = Addition::query()
            ->where('edition_id', $editionId)
            ->whereNull('removed_at')
            ->lockForUpdate()
            ->find($additionId);

        if (! $addition instanceof Addition) {
            throw InvalidAdditionException::notFound($additionId);
        }

        if (AwardWinner::query()->where('addition_id', $addition->id)->whereNull('removed_at')->exists()) {
            throw InvalidAwardException::linkedToWinner();
        }

        $addition->update([
            'removed_at' => $this->clock->now(),
            'removed_by' => $removedBy,
            'removal_reason' => $reason,
            'active_key' => null,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AdditionRemoved,
            actor: $actor,
            subject: AuditSubject::Addition,
            subjectId: $addition->id,
            editionId: $editionId,
            before: [
                'team_id' => $addition->team_id,
                'event_id' => $addition->event_id,
                'awarded_on' => $addition->awarded_on->toDateString(),
                'place' => $addition->place,
                'points_tenths' => $addition->points_tenths,
                'active' => true,
            ],
            after: ['active' => false],
            reason: $reason,
        ));

        $this->recompute->execute($actor, $editionId, StandingView::Official, StandingView::Projected);

        return $addition;
    }
}
