<?php

declare(strict_types=1);

namespace App\Features\Settings\Support;

use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Models\Document;
use App\Features\Settings\Policies\DocumentAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class DocumentAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function authorizeView(ActorData $actor, ?Document $document = null): void
    {
        $allowed = $document instanceof Document
            ? $this->gate->forUser($actor)->allows('view', $document)
            : $this->gate->forUser($actor)->allows('viewAny', Document::class);

        $this->require($allowed, $actor, DocumentAccess::VIEW_ABILITY, $document?->id);
    }

    public function authorizeUpload(ActorData $actor, ?DocumentKind $kind): void
    {
        $this->require($this->gate->forUser($actor)->allows('upload', [Document::class, $kind]), $actor, DocumentAccess::UPLOAD_ABILITY, null);
    }

    public function authorizeUpdate(ActorData $actor, ?Document $document = null): void
    {
        $allowed = $document instanceof Document
            ? $this->gate->forUser($actor)->allows('update', $document)
            : $this->gate->forUser($actor)->allows('update', Document::class);

        $this->require($allowed, $actor, DocumentAccess::UPDATE_ABILITY, $document?->id);
    }

    public function authorizeDelete(ActorData $actor, ?Document $document = null): void
    {
        $allowed = $document instanceof Document
            ? $this->gate->forUser($actor)->allows('delete', $document)
            : $this->gate->forUser($actor)->allows('delete', Document::class);

        $this->require($allowed, $actor, DocumentAccess::DELETE_ABILITY, $document?->id);
    }

    private function require(bool $allowed, ActorData $actor, string $ability, ?int $documentId): void
    {
        if ($allowed) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::Document,
            subjectId: $documentId,
            reason: $ability,
        ));

        throw ForbiddenException::forDocument();
    }
}
