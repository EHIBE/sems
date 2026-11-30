<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use SensitiveParameter;

final readonly class VaultedCredentialData
{
    public function __construct(
        public int $issuerId,
        public string $issuerPanelId,
        public string $label,
        #[SensitiveParameter]
        public string $value,
        public CarbonImmutable $issuedAt,
        public CarbonImmutable $expiresAt,
    ) {}

    public function opensFor(ActorData $actor, string $panelId): bool
    {
        if ($actor->kind !== ActorKind::User || $actor->impersonatorId !== null || $actor->role?->panelId() !== $panelId) {
            return false;
        }

        if ($actor->id === $this->issuerId && $panelId === $this->issuerPanelId) {
            return true;
        }

        return $actor->hasRole(Role::Admin) && $panelId === Role::Admin->panelId();
    }
}
