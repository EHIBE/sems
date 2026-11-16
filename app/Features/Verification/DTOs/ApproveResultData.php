<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

final readonly class ApproveResultData
{
    public function __construct(
        public int $versionId,
        public int $expectedVersionNumber,
        public bool $publish = true,
    ) {}
}
