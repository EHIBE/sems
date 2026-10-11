<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Submissions\Enums\VersionState;

final readonly class ReviewVersionLineData
{
    public function __construct(
        public int $versionId,
        public int $versionNumber,
        public VersionState $state,
        public bool $corrected,
        public bool $isReopen,
    ) {}
}
