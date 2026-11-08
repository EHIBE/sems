<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

use App\Features\Directory\DTOs\TeamData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class ProfileData
{
    /**
     * @param  array<int, string>  $abilities
     */
    public function __construct(
        public ActorKind $kind,
        public ?int $id,
        public string $name,
        public ?string $username,
        public ?Role $role,
        public ?TeamData $team,
        public bool $mustChangePassword,
        public array $abilities,
    ) {}
}
