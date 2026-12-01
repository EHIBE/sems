<?php

declare(strict_types=1);

namespace App\Features\Standings\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class DeductionReportPolicy
{
    public function __construct(private StandingsAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->canViewDeductionReports($this->access->data($actor));
    }

    public function view(Actor|ActorData $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->access->canReportDeductions($this->access->data($actor));
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->create($actor);
    }

    public function review(Actor|ActorData $actor): bool
    {
        return $this->access->canDeliberate($this->access->data($actor));
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
    {
        return false;
    }

    public function restore(): bool
    {
        return false;
    }

    public function restoreAny(): bool
    {
        return false;
    }

    public function forceDelete(): bool
    {
        return false;
    }

    public function forceDeleteAny(): bool
    {
        return false;
    }

    public function replicate(): bool
    {
        return false;
    }
}
