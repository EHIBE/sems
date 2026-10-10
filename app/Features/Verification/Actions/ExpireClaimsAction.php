<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\DTOs\ExpiredClaimsData;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\ClaimReleaser;
use App\Features\Verification\Support\Claims;
use App\Features\Verification\Support\ExpiryOutcome;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::EXPIRE_CLAIMS)]
final readonly class ExpireClaimsAction
{
    private const int BATCH_SIZE = 100;

    private const string REASON = 'The claim expired.';

    public function __construct(
        private VerificationAuthorizer $authorizer,
        private ResultVersions $versions,
        private Claims $claims,
        private ClaimReleaser $releaser,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor): ExpiredClaimsData
    {
        $this->authorizer->authorizeSystem($actor, 'expireClaims', VerificationAbilities::EXPIRE_CLAIMS);

        $released = 0;
        $discarded = 0;
        $conflicted = 0;

        foreach ($this->expiredVersionIds() as $versionId) {
            try {
                $outcome = $this->database->transaction(fn (): ExpiryOutcome => $this->expire($actor, $versionId));
            } catch (VersionConflictException) {
                $conflicted++;

                continue;
            }

            $released += $outcome === ExpiryOutcome::Released ? 1 : 0;
            $discarded += $outcome === ExpiryOutcome::Discarded ? 1 : 0;
        }

        return new ExpiredClaimsData($released, $discarded, $conflicted);
    }

    /**
     * @return list<int>
     */
    private function expiredVersionIds(): array
    {
        $ids = [];

        $claims = Claim::query()
            ->where('expires_at', '<=', $this->clock->now()->utc())
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get(['id', 'result_version_id']);

        foreach ($claims as $claim) {
            $ids[] = $claim->result_version_id;
        }

        return $ids;
    }

    private function expire(ActorData $actor, int $versionId): ExpiryOutcome
    {
        $claim = $this->claims->find($versionId);

        if (! $claim instanceof Claim || ! $claim->hasExpiredAt($this->clock->now())) {
            return ExpiryOutcome::Skipped;
        }

        $version = $this->versions->find($versionId);

        if (! $version instanceof ResultVersionData || $version->state !== VersionState::UnderReview) {
            $this->claims->drop($versionId);

            return ExpiryOutcome::Discarded;
        }

        $this->releaser->release($actor, null, $version, self::REASON);

        return ExpiryOutcome::Released;
    }
}
