<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\PublicRanking\Actions\RepublishSnapshotAction;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Shared\Authorization\ActorData;

final readonly class RefreshAfterDirectoryChange implements DirectoryChangeFollowUp
{
    public const string DEPARTMENT_REASON = 'department_identity_changed';

    public const string CATEGORY_REASON = 'category_name_changed';

    public function __construct(
        private CurrentEdition $editions,
        private StandingsQuery $standings,
        private RecomputeStandingsAction $recompute,
        private RepublishSnapshotAction $republish,
    ) {}

    public function afterDepartmentChange(): void
    {
        $this->refresh(self::DEPARTMENT_REASON);
    }

    public function afterCategoryChange(): void
    {
        $this->refresh(self::CATEGORY_REASON);
    }

    private function refresh(string $reason): void
    {
        $this->recomputeOpenEditions();
        $this->republish->execute(ActorData::system(), $reason);
    }

    private function recomputeOpenEditions(): void
    {
        foreach ($this->editions->all() as $edition) {
            if ($this->hasStandingsToRefresh($edition)) {
                $this->recompute->execute(ActorData::system(), $edition->id);
            }
        }
    }

    private function hasStandingsToRefresh(EditionData $edition): bool
    {
        if ($edition->status === EditionStatus::Closed) {
            return false;
        }

        return $this->standings->latest($edition->id, StandingView::Official) instanceof StandingsData
            || $this->standings->latest($edition->id, StandingView::Projected) instanceof StandingsData;
    }
}
