<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\DTOs\UploadDocumentData;
use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Enums\DocumentPanel;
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
use finfo;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Database\Connection;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

#[RequiresAbility(DocumentAccess::UPLOAD_ABILITY)]
final readonly class UploadDocumentAction
{
    private const string PDF_SIGNATURE = '%PDF-';

    private const int NAME_MAX_LENGTH = 255;

    public function __construct(
        private DocumentAuthorizer $authorizer,
        private Filesystems $filesystems,
        private AuditRecorder $audit,
        private Connection $database,
    ) {}

    public function execute(ActorData $actor, UploadDocumentData $input): Document
    {
        $this->authorizer->authorizeUpload($actor, $input->kind);
        $this->validate($input);

        $path = Document::DIRECTORY.'/'.Str::random(40).'.pdf';

        if (! $this->filesystems->disk(Document::DISK)->put($path, $input->bytes)) {
            throw new RuntimeException('The document could not be stored.');
        }

        try {
            return $this->database->transaction(fn (): Document => $this->create($actor, $input, $path));
        } catch (Throwable $throwable) {
            $this->filesystems->disk(Document::DISK)->delete($path);

            throw $throwable;
        }
    }

    private function create(ActorData $actor, UploadDocumentData $input, string $path): Document
    {
        $document = new Document([
            'title' => $input->title,
            'path' => $path,
            'original_name' => $this->safeName($input->originalName),
            'size' => strlen($input->bytes),
            'uploaded_by' => (int) $actor->id,
        ]);
        $document->kind = $input->kind;
        $document->panel = $input->kind === DocumentKind::Manual ? $input->panel : null;
        $document->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DocumentUploaded,
            actor: $actor,
            subject: AuditSubject::Document,
            subjectId: $document->id,
            after: $document->auditValues(),
        ));

        return $document;
    }

    private function validate(UploadDocumentData $input): void
    {
        if ($input->title === '' || mb_strlen($input->title) > UploadDocumentData::TITLE_MAX_LENGTH || preg_match('/\p{Cc}/u', $input->title) !== 0) {
            throw InvalidDocumentException::title();
        }

        if ($input->kind === DocumentKind::Manual && ! $input->panel instanceof DocumentPanel) {
            throw InvalidDocumentException::panel();
        }

        if (strlen($input->bytes) > UploadDocumentData::MAX_BYTES) {
            throw InvalidDocumentException::tooLarge();
        }

        if (! str_starts_with($input->bytes, self::PDF_SIGNATURE) || new finfo(FILEINFO_MIME_TYPE)->buffer($input->bytes) !== 'application/pdf') {
            throw InvalidDocumentException::notPdf();
        }
    }

    private function safeName(string $name): string
    {
        $clean = trim((string) preg_replace('/[\p{Cc}\\\\\/]+/u', '', basename($name)));

        return $clean === '' ? 'document.pdf' : mb_substr($clean, 0, self::NAME_MAX_LENGTH);
    }
}
