<?php

declare(strict_types=1);

namespace App\Features\Submissions\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class IdempotencyKeyPolicy
{
    public function __construct(private SubmissionsAccess $access) {}

    public function prune(Actor|ActorData $actor): bool
    {
        return $this->access->isSystem($this->access->data($actor));
    }
}
