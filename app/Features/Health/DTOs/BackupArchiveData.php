<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

final readonly class BackupArchiveData
{
    public function __construct(
        public bool $isProduction,
        public bool $hasPassword,
    ) {}

    public function isUnencryptedInProduction(): bool
    {
        return $this->isProduction && ! $this->hasPassword;
    }
}
