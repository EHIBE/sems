<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

use SensitiveParameter;

final readonly class ChangePasswordData
{
    public function __construct(
        #[SensitiveParameter]
        public string $currentPassword,
        #[SensitiveParameter]
        public string $newPassword,
        public ?int $keepTokenId = null,
        public ?string $keepSessionId = null,
    ) {}
}
