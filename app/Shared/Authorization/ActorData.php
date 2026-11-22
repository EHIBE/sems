<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

final readonly class ActorData
{
    public function __construct(
        public ActorKind $kind,
        public ?int $id,
        public ?Role $role,
        public string $name,
        public ?int $impersonatorId = null,
    ) {}

    public static function system(): self
    {
        return new self(ActorKind::System, null, null, 'System');
    }

    public function hasRole(Role ...$roles): bool
    {
        return $this->kind === ActorKind::User
            && $this->role instanceof Role
            && (in_array($this->role, $roles, true) || ($this->role === Role::SuperAdmin && in_array(Role::Admin, $roles, true)));
    }

    public function impersonatedBy(?int $impersonatorId): self
    {
        if ($this->kind !== ActorKind::User || $impersonatorId === $this->id) {
            return $this;
        }

        return new self($this->kind, $this->id, $this->role, $this->name, $impersonatorId);
    }
}
