<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class EvidencePhotoFileData
{
    public function __construct(
        public string $disk,
        public string $path,
        public string $mime,
    ) {}
}
