<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Submissions\DTOs\AttachmentFileData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Policies\SubmissionsAccess;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(SubmissionAbilities::VIEW_ATTACHMENT)]
final readonly class ShowAttachmentAction
{
    public const string NOT_OWNER = 'submissions.not_owner';

    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private SubmissionsAccess $access,
    ) {}

    public function execute(ActorData $actor, int $attachmentId): AttachmentFileData
    {
        $this->authorizer->authorize($actor, 'view', Attachment::class, AuditSubject::ResultVersion, SubmissionAbilities::VIEW_ATTACHMENT);

        $attachment = Attachment::query()->find($attachmentId);

        if (! $attachment instanceof Attachment) {
            throw NotFoundException::for('attachment');
        }

        if ((! $this->access->isStaff($actor) && $this->ownerOf($attachment) !== $actor->id) || ($this->access->readsOnlyOfficial($actor) && ! $this->isOfficial($attachment))) {
            $this->authorizer->refuse($actor, AuditSubject::ResultVersion, $attachment->result_version_id, null, self::NOT_OWNER, NotFoundException::for('attachment'));
        }

        return new AttachmentFileData($attachment->disk, $attachment->path, $attachment->mime, $attachment->size);
    }

    private function isOfficial(Attachment $attachment): bool
    {
        return $attachment->result_version_id !== null
            && ResultVersion::query()->whereKey($attachment->result_version_id)->whereIn('state', VersionState::officialValues())->exists();
    }

    private function ownerOf(Attachment $attachment): ?int
    {
        if ($attachment->result_version_id !== null) {
            return ResultVersion::query()->whereKey($attachment->result_version_id)->first(['id', 'created_by'])?->created_by;
        }

        return ForfeitReport::query()->whereKey($attachment->forfeit_report_id)->first(['id', 'reported_by'])?->reported_by;
    }
}
