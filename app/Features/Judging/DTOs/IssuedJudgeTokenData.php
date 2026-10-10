<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use Carbon\CarbonImmutable;
use SensitiveParameter;

final readonly class IssuedJudgeTokenData
{
    /**
     * @param  list<string>  $abilities
     */
    public function __construct(
        #[SensitiveParameter]
        public string $plainTextToken,
        public CarbonImmutable $expiresAt,
        public array $abilities,
        public string $handle,
        public string $name,
        public int $assignmentId,
    ) {}
}
