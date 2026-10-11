<?php

declare(strict_types=1);

namespace App\Features\Submissions\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class AttachmentPolicy
{
    public function __construct(private SubmissionsAccess $access) {}

    public function view(Actor|ActorData $actor): bool
    {
        $data = $this->access->data($actor);

        return $this->access->isStaff($data) || $this->access->isVolunteer($data);
    }

    public function attach(Actor|ActorData $actor): bool
    {
        return $this->access->isVolunteer($this->access->data($actor));
    }
}
