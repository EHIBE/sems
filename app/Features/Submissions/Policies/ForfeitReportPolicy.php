<?php

declare(strict_types=1);

namespace App\Features\Submissions\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class ForfeitReportPolicy
{
    public function __construct(private SubmissionsAccess $access) {}

    public function report(Actor|ActorData $actor): bool
    {
        return $this->access->isVolunteer($this->access->data($actor));
    }

    public function attach(Actor|ActorData $actor): bool
    {
        return $this->access->isVolunteer($this->access->data($actor));
    }

    public function resolve(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulatorOrSystem($this->access->data($actor));
    }
}
