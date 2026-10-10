<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\DTOs\AttachForfeitPhotoData;
use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\PhotoUploader;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Features\Submissions\Support\SubmissionPreconditions;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Media\StoredPhoto;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(SubmissionAbilities::ATTACH_FORFEIT_PHOTO)]
final readonly class AttachForfeitPhotoAction
{
    public const string NOT_OWNER = 'submissions.not_owner';

    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private SubmissionPreconditions $preconditions,
        private PhotoUploader $uploader,
        private EventCatalog $events,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, AttachForfeitPhotoData $input): AttachmentData
    {
        $this->authorizer->authorize($actor, 'attach', ForfeitReport::class, AuditSubject::ForfeitReport, SubmissionAbilities::ATTACH_FORFEIT_PHOTO, $input->reportId);

        $report = $this->ownedReport($actor, $input->reportId);

        $this->preconditions->attachable($actor, $report->event_id);
        $this->guardAcceptsPhotos($report);

        $attachment = $this->uploader->upload(
            $input->bytes,
            "forfeit-reports/{$report->event_id}/{$report->id}",
            fn (StoredPhoto $stored): Attachment => $this->database->transaction(fn (): Attachment => $this->record($actor, $input->reportId, $stored)),
        );

        return $attachment->toData();
    }

    private function ownedReport(ActorData $actor, int $reportId): ForfeitReport
    {
        $report = ForfeitReport::query()->find($reportId, ['id', 'event_id', 'reported_by', 'status']);

        if ($report instanceof ForfeitReport && $report->reported_by === $actor->id) {
            return $report;
        }

        $this->authorizer->refuse($actor, AuditSubject::ForfeitReport, $reportId, null, self::NOT_OWNER, NotFoundException::for('forfeit report'));
    }

    private function guardAcceptsPhotos(ForfeitReport $report): void
    {
        if ($report->status !== ForfeitReportStatus::Reported) {
            throw VersionConflictException::reportClosed();
        }

        if (Attachment::query()->where('forfeit_report_id', $report->id)->count() >= PhotoUploader::MAX_PER_PARENT) {
            throw InvalidResultException::forField('photo', 'A forfeit report can have at most '.PhotoUploader::MAX_PER_PARENT.' photos.', 'The photo cannot be attached.');
        }
    }

    private function record(ActorData $actor, int $reportId, StoredPhoto $stored): Attachment
    {
        $report = ForfeitReport::query()->lockForUpdate()->findOrFail($reportId);

        $this->guardAcceptsPhotos($report);

        $attachment = $this->uploader->record($stored, AttachmentKind::ForfeitPhoto, null, $report->id);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::ForfeitPhotoAttached,
            actor: $actor,
            subject: AuditSubject::ForfeitReport,
            subjectId: $report->id,
            editionId: $this->events->find($report->event_id)?->editionId,
            after: ['attachment_id' => $attachment->id, 'size' => $attachment->size],
        ));

        return $attachment;
    }
}
