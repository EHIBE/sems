<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\DTOs\UploadDocumentData;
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
use Illuminate\Database\Connection;

#[RequiresAbility(DocumentAccess::UPDATE_ABILITY)]
final readonly class RenameDocumentAction
{
    public function __construct(
        private DocumentAuthorizer $authorizer,
        private AuditRecorder $audit,
        private Connection $database,
    ) {}

    public function execute(ActorData $actor, int $documentId, string $title): Document
    {
        $this->authorizer->authorizeUpdate($actor);

        if ($title === '' || mb_strlen($title) > UploadDocumentData::TITLE_MAX_LENGTH || preg_match('/\p{Cc}/u', $title) !== 0) {
            throw InvalidDocumentException::title();
        }

        return $this->database->transaction(function () use ($actor, $documentId, $title): Document {
            $document = Document::query()->lockForUpdate()->find($documentId);

            if (! $document instanceof Document) {
                throw InvalidDocumentException::notFound();
            }

            $this->authorizer->authorizeUpdate($actor, $document);

            $before = $document->auditValues();
            $document->title = $title;

            if (! $document->isDirty()) {
                return $document;
            }

            $document->save();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::DocumentUpdated,
                actor: $actor,
                subject: AuditSubject::Document,
                subjectId: $document->id,
                before: $before,
                after: $document->auditValues(),
            ));

            return $document;
        });
    }
}
