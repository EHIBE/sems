<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

final readonly class ReleasedSnapshotData
{
    public function __construct(
        public PublishedSnapshotData $snapshot,
        public int $versionsReleased,
    ) {}
}
