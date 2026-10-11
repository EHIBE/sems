<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

final readonly class AttachmentFileData
{
    public function __construct(
        public string $disk,
        public string $path,
        public string $mime,
        public int $size,
    ) {}
}
