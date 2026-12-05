<?php

declare(strict_types=1);

namespace App\Features\Settings\Policies;

use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Enums\DocumentPanel;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final readonly class DocumentAccess
{
    public const string VIEW_ABILITY = 'documents.view';

    public const string UPLOAD_ABILITY = 'documents.upload';

    public const string UPDATE_ABILITY = 'documents.update';

    public const string DELETE_ABILITY = 'documents.delete';

    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function canViewAny(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication);
    }

    public function canView(ActorData $actor, DocumentKind $kind, ?DocumentPanel $panel): bool
    {
        if (! $this->canViewAny($actor)) {
            return false;
        }

        if ($kind === DocumentKind::Guideline || $actor->hasRole(Role::Admin)) {
            return true;
        }

        return $panel instanceof DocumentPanel && DocumentPanel::forRole($actor->role) === $panel;
    }

    public function canManage(ActorData $actor, ?DocumentKind $kind): bool
    {
        return match ($kind) {
            DocumentKind::Guideline => $actor->hasRole(Role::Organizer),
            DocumentKind::Manual => $actor->hasRole(Role::Admin),
            null => $actor->hasRole(Role::Admin, Role::Organizer),
        };
    }
}
