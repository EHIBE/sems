<?php

declare(strict_types=1);

namespace App\Shared\Media;

final readonly class StoredPhoto
{
    public function __construct(
        public string $disk,
        public string $path,
        public string $mime,
        public int $size,
        public string $sha256,
    ) {}
}
