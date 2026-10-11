<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class TabulationData
{
    public function __construct(
        public int $tabulationId,
        public int $resultVersionId,
        public bool $isFinalRanking,
        public bool $isUnchanged,
    ) {}
}
