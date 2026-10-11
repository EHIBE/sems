<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

final readonly class BackupTargetData
{
    /**
     * @param  array<int, string>  $disks
     */
    public function __construct(
        public string $backupName,
        public array $disks,
    ) {}

    public function hasOffsiteDisk(): bool
    {
        return count($this->disks) > 1;
    }
}
