<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\DTOs\CurtainScheduleData;
use App\Features\PublicRanking\Models\CurtainSchedule;
use App\Features\PublicRanking\Models\Queries\StandingsCurtainQuery;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Features\Standings\Contracts\DayPointsQuery;
use App\Features\Standings\Enums\DayStatus;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(PublicRankingAccess::CURTAIN_ABILITY)]
final readonly class HideStandingsOnScheduleAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private StandingsCurtainQuery $curtains,
        private CurrentEdition $editions,
        private DayPointsQuery $dayPoints,
        private HideStandingsAction $hide,
        private ConnectionInterface $database,
        private Clock $clock,
        private string $timezone = 'Asia/Manila',
    ) {}

    public function execute(ActorData $actor): bool
    {
        $this->authorizer->authorizeScheduledHide($actor);

        $edition = $this->curtains->publicEdition();

        if (! $edition instanceof EditionData || $edition->isRehearsal() || $edition->id !== $this->editions->activeReal()?->id) {
            return false;
        }

        $now = $this->clock->now();
        $today = $now->setTimezone($this->timezone)->toDateString();
        $schedule = $this->curtains->scheduleFor($edition->id);

        if (! $schedule instanceof CurtainScheduleData || ! $this->isHideDue($schedule, $edition->id, $now, $today)) {
            return false;
        }

        return $this->database->transaction(fn (): bool => $this->hideOnce($actor, $edition->id, $now, $today));
    }

    private function hideOnce(ActorData $actor, int $editionId, CarbonImmutable $now, string $today): bool
    {
        $row = $this->curtains->lockedSchedule($editionId);

        if (! $row instanceof CurtainSchedule || $row->last_hidden_on?->toDateString() === $today) {
            return false;
        }

        $schedule = $this->curtains->scheduleData($row);

        if (! $this->isHideDue($schedule, $editionId, $now, $today)) {
            return false;
        }

        $row->update(['last_hidden_on' => $today]);

        if ($this->curtains->forEdition($editionId) instanceof CurtainData) {
            return false;
        }

        return $this->hide->execute($actor, $schedule->curtain);
    }

    private function isHideDue(CurtainScheduleData $schedule, int $editionId, CarbonImmutable $now, string $today): bool
    {
        if ($schedule->hideAt !== null && $now->setTimezone($this->timezone)->format('H:i') >= $schedule->hideAt) {
            return true;
        }

        if (! $schedule->hideAfterLastEvent) {
            return false;
        }

        $day = $this->dayPoints->forEdition($editionId, $today);

        return $day->day === $today && $day->status === DayStatus::Final;
    }
}
