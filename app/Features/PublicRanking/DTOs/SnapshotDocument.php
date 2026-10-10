<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

final readonly class SnapshotDocument
{
    public function __construct(
        public int $version,
        public string $json,
    ) {}
}
