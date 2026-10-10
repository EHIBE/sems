<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

final readonly class DiskReadingData
{
    public function __construct(
        public string $label,
        public int $freeBytes,
        public int $totalBytes,
    ) {}

    public function usedPercent(): int
    {
        if ($this->totalBytes <= 0) {
            return 100;
        }

        return intdiv(max(0, $this->totalBytes - $this->freeBytes) * 100, $this->totalBytes);
    }
}
