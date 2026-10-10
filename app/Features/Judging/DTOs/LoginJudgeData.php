<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use SensitiveParameter;

final readonly class LoginJudgeData
{
    public function __construct(
        public string $handle,
        #[SensitiveParameter]
        public string $pin,
    ) {}
}
