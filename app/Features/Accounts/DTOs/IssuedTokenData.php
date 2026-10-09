<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

use Carbon\CarbonImmutable;
use SensitiveParameter;

final readonly class IssuedTokenData
{
    public function __construct(
        #[SensitiveParameter]
        public string $plainTextToken,
        public CarbonImmutable $expiresAt,
        public ProfileData $profile,
    ) {}
}
