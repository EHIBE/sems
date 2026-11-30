<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use Carbon\CarbonImmutable;

final readonly class ShownPinData
{
    public function __construct(
        public IssuedPinData $issued,
        public CarbonImmutable $expiresAt,
    ) {}
}
