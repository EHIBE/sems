<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use SensitiveParameter;

final readonly class IssuedPin
{
    public function __construct(
        #[SensitiveParameter]
        public string $plain,
        public string $hash,
    ) {}
}
