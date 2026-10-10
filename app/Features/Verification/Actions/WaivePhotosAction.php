<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\WaivePhotosData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\Claims;
use App\Features\Verification\Support\ConcurrencyGuard;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\PhotoGuard;
use App\Features\Verification\Support\ReasonRule;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::WAIVE_PHOTOS)]
final readonly class WaivePhotosAction
{
    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private ConcurrencyGuard $concurrency,
        private Claims $claims,
        private PhotoGuard $photos,
        private DecisionRecorder $decisions,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, WaivePhotosData $input): ResultVersionData
    {
        $userId = $this->authorizer->authorize($actor, 'waivePhotos', VerificationAbilities::WAIVE_PHOTOS, AuditSubject::ResultVersion, $input->versionId);
        $reason = ReasonRule::required($input->reason);

        return $this->database->transaction(fn (): ResultVersionData => $this->waive($actor, $userId, $input, $reason));
    }

    private function waive(ActorData $actor, int $userId, WaivePhotosData $input, string $reason): ResultVersionData
    {
        $version = $this->subjects->lockedVersion($input->versionId);
        $event = $this->subjects->event($version->eventId);

        $this->concurrency->ensure($version, $input->expectedVersionNumber, [VersionState::Submitted, VersionState::UnderReview]);
        $this->claims->ensureAvailableTo($version, $userId);

        if (! $version->photosPending()) {
            throw InvalidDecisionException::noPhotosToWaive();
        }

        if ($this->photos->isWaived($version->id)) {
            throw InvalidDecisionException::alreadyWaived();
        }

        $this->decisions->record($version->id, VerificationDecision::PhotoWaived, $userId, $version->state, $version->state, $reason);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::ResultPhotoWaived,
            actor: $actor,
            subject: AuditSubject::ResultVersion,
            subjectId: $version->id,
            editionId: $event->editionId,
            before: ['photos_expected' => $version->photosExpected, 'photos_received' => $version->photosReceived],
            after: ['photos_waived' => true],
            reason: $reason,
        ));

        return $version;
    }
}
