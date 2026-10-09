<?php

declare(strict_types=1);

namespace App\Features\Directory\DTOs;

final readonly class CategoryData
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $colorToken,
        public int $sort,
    ) {}
}
