<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

final readonly class ExpiredClaimsData
{
    public function __construct(
        public int $released,
        public int $discarded,
        public int $conflicted,
    ) {}
}
