<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\Models\Queries\PublicSnapshotLocator;

final readonly class ShowPublishedSnapshotAction
{
    public function __construct(private PublicSnapshotLocator $snapshots) {}

    public function execute(): ?PublishedSnapshotData
    {
        return $this->snapshots->latest();
    }
}
