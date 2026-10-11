<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Verification\DTOs\ReleaseClaimData;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\ClaimReleaser;
use App\Features\Verification\Support\Claims;
use App\Features\Verification\Support\ConcurrencyGuard;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::RELEASE)]
final readonly class ReleaseClaimAction
{
    private const string RELEASED_REASON = 'The claim was released by its holder.';

    private const string EXPIRED_REASON = 'The claim expired.';

    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private ConcurrencyGuard $concurrency,
        private Claims $claims,
        private ClaimReleaser $releaser,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, ReleaseClaimData $input): ResultVersionData
    {
        $userId = $this->authorizer->authorize($actor, 'release', VerificationAbilities::RELEASE, AuditSubject::ResultVersion, $input->versionId);

        return $this->database->transaction(fn (): ResultVersionData => $this->release($actor, $userId, $input));
    }

    private function release(ActorData $actor, int $userId, ReleaseClaimData $input): ResultVersionData
    {
        $version = $this->subjects->lockedVersion($input->versionId);

        $this->concurrency->ensure($version, $input->expectedVersionNumber, VersionTransition::Release->allowedFrom());

        $claim = $this->claims->findForUpdate($version->id);
        $isHolder = $claim instanceof Claim && $claim->isHeldBy($userId);

        if ($claim instanceof Claim && ! $isHolder && $this->claims->isActive($claim)) {
            throw ClaimHeldException::byAnotherMember($version->versionNumber, $version->state, $claim->expires_at);
        }

        return $this->releaser->release($actor, $userId, $version, $isHolder ? self::RELEASED_REASON : self::EXPIRED_REASON);
    }
}
