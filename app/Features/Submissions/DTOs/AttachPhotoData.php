<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

final readonly class AttachPhotoData
{
    public function __construct(
        public int $versionId,
        public string $bytes,
    ) {}
}
