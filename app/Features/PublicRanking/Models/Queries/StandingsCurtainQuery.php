<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models\Queries;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\Models\StandingsCurtain;

final readonly class StandingsCurtainQuery
{
    public function __construct(
        private CurrentEdition $editions,
        private PublicSnapshotLocator $snapshots,
    ) {}

    public function publicEdition(): ?EditionData
    {
        $latest = $this->snapshots->latest();

        if ($latest instanceof PublishedSnapshotData) {
            return $this->editions->find($latest->editionId);
        }

        return $this->editions->publicCandidates()[0] ?? null;
    }

    public function forEdition(int $editionId): ?CurtainData
    {
        $curtain = StandingsCurtain::query()->where('edition_id', $editionId)->first();

        return $curtain instanceof StandingsCurtain ? $this->data($curtain) : null;
    }

    public function lockedForEdition(int $editionId): ?StandingsCurtain
    {
        return StandingsCurtain::query()->where('edition_id', $editionId)->lockForUpdate()->first();
    }

    public function data(StandingsCurtain $curtain): CurtainData
    {
        return new CurtainData($curtain->mode, $curtain->headline, $curtain->message, $curtain->reveal_at);
    }
}
