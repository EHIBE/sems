<?php

declare(strict_types=1);

namespace App\Features\Settings\Policies;

use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Models\Document;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class DocumentPolicy
{
    public function __construct(private DocumentAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->canViewAny($this->access->data($actor));
    }

    public function view(Actor|ActorData $actor, Document $document): bool
    {
        return $this->access->canView($this->access->data($actor), $document->kind, $document->panel);
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->upload($actor);
    }

    public function upload(Actor|ActorData $actor, ?DocumentKind $kind = null): bool
    {
        return $this->access->canManage($this->access->data($actor), $kind);
    }

    public function update(Actor|ActorData $actor, ?Document $document = null): bool
    {
        return $this->access->canManage($this->access->data($actor), $document?->kind);
    }

    public function delete(Actor|ActorData $actor, ?Document $document = null): bool
    {
        return $this->access->canManage($this->access->data($actor), $document?->kind);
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
