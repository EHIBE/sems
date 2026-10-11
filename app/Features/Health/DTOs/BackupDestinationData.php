<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

use Carbon\CarbonImmutable;

final readonly class BackupDestinationData
{
    public function __construct(
        public string $diskName,
        public bool $isReachable,
        public ?CarbonImmutable $newestAt,
        public int $backupCount,
    ) {}

    public static function unreachable(string $diskName): self
    {
        return new self($diskName, false, null, 0);
    }
}
