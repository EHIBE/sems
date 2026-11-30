<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

final readonly class CredentialKey
{
    public const string PASSWORD = 'password';

    public const string PIN = 'pin';

    private function __construct(
        public string $kind,
        public int $targetId,
    ) {}

    public static function password(int $userId): self
    {
        return new self(self::PASSWORD, $userId);
    }

    public static function pin(int $assignmentId): self
    {
        return new self(self::PIN, $assignmentId);
    }

    public function cacheKey(): string
    {
        return 'sems:credential:'.$this->kind.':'.$this->targetId;
    }
}
