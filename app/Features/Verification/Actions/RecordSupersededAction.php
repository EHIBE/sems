<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\Claims;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::RECORD_SUPERSEDED)]
final readonly class RecordSupersededAction
{
    private const string REASON = 'Replaced by a newer version.';

    public function __construct(
        private VerificationAuthorizer $authorizer,
        private ResultVersions $versions,
        private Claims $claims,
        private DecisionRecorder $decisions,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $versionId): bool
    {
        $this->authorizer->authorizeSystem($actor, 'recordSuperseded', VerificationAbilities::RECORD_SUPERSEDED);

        return $this->database->transaction(fn (): bool => $this->record($versionId));
    }

    private function record(int $versionId): bool
    {
        $version = $this->versions->find($versionId);

        if (! $version instanceof ResultVersionData || $version->state !== VersionState::Superseded || $this->isRecorded($versionId)) {
            return false;
        }

        $wasUnderReview = $this->claims->find($versionId) instanceof Claim;

        $this->claims->drop($versionId);
        $this->decisions->record(
            $versionId,
            VerificationDecision::Superseded,
            null,
            $wasUnderReview ? VersionState::UnderReview : VersionState::Submitted,
            VersionState::Superseded,
            self::REASON,
        );

        return true;
    }

    private function isRecorded(int $versionId): bool
    {
        return Decision::query()
            ->where('result_version_id', $versionId)
            ->where('decision', VerificationDecision::Superseded->value)
            ->exists();
    }
}
