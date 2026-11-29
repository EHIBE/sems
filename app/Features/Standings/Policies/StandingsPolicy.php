<?php

declare(strict_types=1);

namespace App\Features\Standings\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class StandingsPolicy
{
    public function __construct(private StandingsAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->canView($this->access->data($actor));
    }

    public function view(Actor|ActorData $actor): bool
    {
        return $this->access->canView($this->access->data($actor));
    }

    public function recompute(Actor|ActorData $actor): bool
    {
        return $this->access->canRecompute($this->access->data($actor));
    }

    public function recordTieDecision(Actor|ActorData $actor): bool
    {
        return $this->access->canDecideTie($this->access->data($actor));
    }

    public function deliberate(Actor|ActorData $actor): bool
    {
        return $this->access->canDeliberate($this->access->data($actor));
    }

    public function award(Actor|ActorData $actor): bool
    {
        return $this->access->canAward($this->access->data($actor));
    }

    public function manageAwards(Actor|ActorData $actor): bool
    {
        return $this->access->canManageAwards($this->access->data($actor));
    }

    public function assignAwardWinner(Actor|ActorData $actor): bool
    {
        return $this->access->canAssignAwardWinners($this->access->data($actor));
    }
}
