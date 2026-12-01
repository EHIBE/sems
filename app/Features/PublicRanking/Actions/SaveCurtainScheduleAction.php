<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\DTOs\CurtainScheduleData;
use App\Features\PublicRanking\Exceptions\CurtainNotAllowedException;
use App\Features\PublicRanking\Exceptions\InvalidCurtainException;
use App\Features\PublicRanking\Models\CurtainSchedule;
use App\Features\PublicRanking\Models\Queries\StandingsCurtainQuery;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\CurtainRules;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(PublicRankingAccess::CURTAIN_ABILITY)]
final readonly class SaveCurtainScheduleAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private StandingsCurtainQuery $curtains,
        private CurtainRules $rules,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, CurtainScheduleData $schedule): bool
    {
        $this->authorizer->authorizeCurtainSchedule($actor);
        $this->rules->validate($schedule->curtain, $this->clock->now());

        if ($schedule->hideAt !== null && preg_match(CurtainScheduleData::HIDE_AT_PATTERN, $schedule->hideAt) !== 1) {
            throw InvalidCurtainException::hideTime();
        }

        $edition = $this->curtains->publicEdition();

        if (! $edition instanceof EditionData) {
            throw CurtainNotAllowedException::noPublicEdition();
        }

        return $this->database->transaction(fn (): bool => $this->save($actor, $edition, $schedule));
    }

    private function save(ActorData $actor, EditionData $edition, CurtainScheduleData $schedule): bool
    {
        $existing = $this->curtains->lockedSchedule($edition->id);
        $before = $existing instanceof CurtainSchedule ? $this->curtains->scheduleData($existing) : null;

        if ($before?->auditValues() === $schedule->auditValues()) {
            return false;
        }

        $row = CurtainSchedule::query()->updateOrCreate(['edition_id' => $edition->id], [
            'hide_after_last_event' => $schedule->hideAfterLastEvent,
            'hide_at' => $schedule->hideAt,
            'mode' => $schedule->curtain->mode,
            'headline' => $schedule->curtain->headline,
            'message' => $schedule->curtain->message,
            'follow_url' => $schedule->curtain->followUrl,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::CurtainScheduleUpdated,
            actor: $actor,
            subject: AuditSubject::CurtainSchedule,
            subjectId: $row->id,
            editionId: $edition->id,
            before: $before?->auditValues(),
            after: $schedule->auditValues(),
        ));

        return true;
    }
}
