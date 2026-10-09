<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

final readonly class AttachForfeitPhotoData
{
    public function __construct(
        public int $reportId,
        public string $bytes,
    ) {}
}
