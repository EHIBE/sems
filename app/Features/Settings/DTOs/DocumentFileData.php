<?php

declare(strict_types=1);

namespace App\Features\Settings\DTOs;

final readonly class DocumentFileData
{
    public function __construct(
        public string $disk,
        public string $path,
        public string $name,
    ) {}
}
