<?php

declare(strict_types=1);

namespace App\Features\Settings\Policies;

use App\Features\Settings\Models\HelpTicket;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class HelpTicketPolicy
{
    public function __construct(private HelpTicketAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->canViewAny($this->access->data($actor));
    }

    public function view(Actor|ActorData $actor, HelpTicket $ticket): bool
    {
        return $this->access->canView($this->access->data($actor), $ticket->requester_id);
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->access->canOpen($this->access->data($actor));
    }

    public function reply(Actor|ActorData $actor): bool
    {
        return $this->access->canAnswer($this->access->data($actor));
    }

    public function close(Actor|ActorData $actor): bool
    {
        return $this->access->canAnswer($this->access->data($actor));
    }

    public function update(): bool
    {
        return false;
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
