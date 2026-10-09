<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\DTOs\ProfileData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\ProfileFactory;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;

final readonly class ShowProfileAction
{
    private const array COLUMNS = ['id', 'name', 'username', 'role', 'department_id', 'must_change_password'];

    public function __construct(private ProfileFactory $profiles) {}

    /**
     * @param  array<int, string>  $abilities
     */
    public function execute(ActorData $actor, array $abilities): ProfileData
    {
        if ($actor->kind !== ActorKind::User || $actor->id === null) {
            return $this->profiles->forActor($actor, $abilities);
        }

        return $this->profiles->forUser(User::query()->findOrFail($actor->id, self::COLUMNS), $abilities);
    }
}
