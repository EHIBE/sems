<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Verification\Enums\LifecycleStage;
use Carbon\CarbonImmutable;

final readonly class LifecycleRowData
{
    public function __construct(
        public int $eventId,
        public string $eventName,
        public string $categoryName,
        public LifecycleStage $stage,
        public ?int $latestVersionId,
        public ?int $officialVersionId,
        public ?CarbonImmutable $releaseAt,
        public ?CarbonImmutable $publishedAt,
        public ?CarbonImmutable $lockedAt,
    ) {}
}
