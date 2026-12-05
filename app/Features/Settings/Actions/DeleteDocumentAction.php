<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\Exceptions\InvalidDocumentException;
use App\Features\Settings\Models\Document;
use App\Features\Settings\Policies\DocumentAccess;
use App\Features\Settings\Support\DocumentAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Database\Connection;

#[RequiresAbility(DocumentAccess::DELETE_ABILITY)]
final readonly class DeleteDocumentAction
{
    public function __construct(
        private DocumentAuthorizer $authorizer,
        private Filesystems $filesystems,
        private AuditRecorder $audit,
        private Connection $database,
    ) {}

    public function execute(ActorData $actor, int $documentId): void
    {
        $this->authorizer->authorizeDelete($actor);

        $this->database->transaction(function () use ($actor, $documentId): void {
            $document = Document::query()->lockForUpdate()->find($documentId);

            if (! $document instanceof Document) {
                throw InvalidDocumentException::notFound();
            }

            $this->authorizer->authorizeDelete($actor, $document);

            $before = $document->auditValues();
            $path = $document->path;
            $document->delete();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::DocumentDeleted,
                actor: $actor,
                subject: AuditSubject::Document,
                subjectId: $documentId,
                before: $before,
            ));

            $this->database->afterCommit(fn () => $this->filesystems->disk(Document::DISK)->delete($path));
        });
    }
}
