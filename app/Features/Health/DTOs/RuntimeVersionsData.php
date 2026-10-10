<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

final readonly class RuntimeVersionsData
{
    public function __construct(
        public string $php,
        public string $laravel,
        public string $app,
    ) {}
}
