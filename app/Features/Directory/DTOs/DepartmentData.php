<?php

declare(strict_types=1);

namespace App\Features\Directory\DTOs;

final readonly class DepartmentData
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public string $teamName,
        public string $colorFill,
        public string $colorText,
        public ?string $colorOutline,
        public ?string $logoPath,
    ) {}
}
