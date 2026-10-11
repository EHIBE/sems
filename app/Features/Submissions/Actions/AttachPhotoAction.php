<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\DTOs\AttachPhotoData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Events\LateEvidenceAttached;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ResultVersion;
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
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(SubmissionAbilities::ATTACH_PHOTO)]
final readonly class AttachPhotoAction
{
    public const string NOT_OWNER = 'submissions.not_owner';

    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private SubmissionPreconditions $preconditions,
        private PhotoUploader $uploader,
        private EventCatalog $events,
        private AuditRecorder $audit,
        private Dispatcher $dispatcher,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, AttachPhotoData $input): AttachmentData
    {
        $this->authorizer->authorize($actor, 'attach', Attachment::class, AuditSubject::ResultVersion, SubmissionAbilities::ATTACH_PHOTO, $input->versionId);

        $version = $this->ownedVersion($actor, $input->versionId);

        $this->preconditions->attachable($actor, $version->event_id);
        $this->guardAcceptsPhotos($version);

        $attachment = $this->uploader->upload(
            $input->bytes,
            "results/{$version->event_id}/{$version->id}",
            fn (StoredPhoto $stored): Attachment => $this->database->transaction(fn (): Attachment => $this->record($actor, $input->versionId, $stored)),
        );

        return $attachment->toData();
    }

    private function ownedVersion(ActorData $actor, int $versionId): ResultVersion
    {
        $version = ResultVersion::query()->find($versionId, ['id', 'event_id', 'version_number', 'created_by', 'state']);

        if ($version instanceof ResultVersion && $version->isOwnedBy((int) $actor->id)) {
            return $version;
        }

        $this->authorizer->refuse($actor, AuditSubject::ResultVersion, $versionId, null, self::NOT_OWNER, NotFoundException::for('result'));
    }

    private function guardAcceptsPhotos(ResultVersion $version): void
    {
        if (! $this->acceptsPhotos($version->state)) {
            throw VersionConflictException::stateNotAllowed($version->version_number, $version->state);
        }

        if ($this->photoCount($version->id) >= PhotoUploader::MAX_PER_PARENT) {
            throw InvalidResultException::forField('photo', 'A result can have at most '.PhotoUploader::MAX_PER_PARENT.' photos.', 'The photo cannot be attached.');
        }
    }

    private function acceptsPhotos(VersionState $state): bool
    {
        return $state->isAwaitingReview() || $state->isOfficial();
    }

    private function photoCount(int $versionId): int
    {
        return Attachment::query()->where('result_version_id', $versionId)->count();
    }

    private function record(ActorData $actor, int $versionId, StoredPhoto $stored): Attachment
    {
        $version = ResultVersion::query()->lockForUpdate()->findOrFail($versionId);

        $this->guardAcceptsPhotos($version);

        $kind = $version->state->isOfficial() ? AttachmentKind::LateEvidence : AttachmentKind::ScoreSheet;
        $attachment = $this->uploader->record($stored, $kind, $version->id, null);
        $editionId = $this->events->find($version->event_id)?->editionId;

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::ResultPhotoAttached,
            actor: $actor,
            subject: AuditSubject::ResultVersion,
            subjectId: $version->id,
            editionId: $editionId,
            after: ['attachment_id' => $attachment->id, 'kind' => $kind->value, 'size' => $attachment->size],
        ));

        if ($kind === AttachmentKind::LateEvidence && $editionId !== null) {
            $this->dispatcher->dispatch(new LateEvidenceAttached($editionId, $version->event_id, $version->id, $attachment->id));
        }

        return $attachment;
    }
}
