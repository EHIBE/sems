<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Verification\DTOs\OpenResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultOpenedForReview;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\ClaimReleaser;
use App\Features\Verification\Support\Claims;
use App\Features\Verification\Support\ConcurrencyGuard;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::OPEN)]
final readonly class OpenResultAction
{
    private const string EXPIRED_REASON = 'The claim expired.';

    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private ConcurrencyGuard $concurrency,
        private Claims $claims,
        private ClaimReleaser $releaser,
        private SettingsReader $settings,
        private TransitionResultVersionAction $transition,
        private DecisionRecorder $decisions,
        private Dispatcher $dispatcher,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, OpenResultData $input): ResultVersionData
    {
        $userId = $this->authorizer->authorize($actor, 'open', VerificationAbilities::OPEN, AuditSubject::ResultVersion, $input->versionId);

        return $this->database->transaction(fn (): ResultVersionData => $this->open($actor, $userId, $input));
    }

    private function open(ActorData $actor, int $userId, OpenResultData $input): ResultVersionData
    {
        $version = $this->subjects->lockedVersion($input->versionId);

        if ($version->state !== VersionState::UnderReview) {
            return $this->start($actor, $userId, $input, $version);
        }

        $this->concurrency->ensure($version, $input->expectedVersionNumber, [VersionState::UnderReview]);

        $claim = $this->claims->findForUpdate($version->id);

        if ($claim instanceof Claim && $this->claims->isActive($claim)) {
            return $this->alreadyHeld($claim, $userId, $version);
        }

        $released = $this->releaser->release(ActorData::system(), null, $version, self::EXPIRED_REASON);

        return $this->start($actor, $userId, $input, $released);
    }

    private function alreadyHeld(Claim $claim, int $userId, ResultVersionData $version): ResultVersionData
    {
        if (! $claim->isHeldBy($userId)) {
            throw ClaimHeldException::byAnotherMember($version->versionNumber, $version->state, $claim->expires_at);
        }

        return $version;
    }

    private function start(ActorData $actor, int $userId, OpenResultData $input, ResultVersionData $version): ResultVersionData
    {
        $this->concurrency->ensure($version, $input->expectedVersionNumber, VersionTransition::Open->allowedFrom());

        $event = $this->subjects->event($version->eventId);
        $opened = $this->transition->execute($actor, new TransitionData($version->id, $input->expectedVersionNumber, VersionTransition::Open));

        $this->claims->issue($opened->id, $userId, $this->settings->integer(SettingKey::VerificationClaimMinutes, $event->editionId));
        $this->decisions->record($opened->id, VerificationDecision::Opened, $userId, VersionState::Submitted, VersionState::UnderReview);

        $this->dispatcher->dispatch(new ResultOpenedForReview(
            editionId: $event->editionId,
            eventId: $event->id,
            roundId: $opened->roundId,
            versionId: $opened->id,
            versionNumber: $opened->versionNumber,
            claimedByUserId: $userId,
            volunteerUserId: $opened->createdBy,
        ));

        return $opened;
    }
}
