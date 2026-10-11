<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

final readonly class PublishedSnapshotData
{
    /**
     * @param  array<string, mixed>  $payload  The public document exactly as released
     */
    public function __construct(
        public int $editionId,
        public int $version,
        public array $payload,
    ) {}
}
