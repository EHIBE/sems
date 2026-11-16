<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\Queries\ResultVersionReader;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Features\Submissions\Support\VersionAuditor;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(SubmissionAbilities::TRANSITION)]
final readonly class ScheduleReleaseAction
{
    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private EventCatalog $events,
        private ResultVersionReader $reader,
        private VersionAuditor $auditor,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $versionId, int $expectedVersionNumber, CarbonImmutable $releaseAt): ResultVersionData
    {
        $this->authorizer->authorize($actor, 'transition', ResultVersion::class, AuditSubject::ResultVersion, SubmissionAbilities::TRANSITION, $versionId);

        return $this->database->transaction(fn (): ResultVersionData => $this->schedule($actor, $versionId, $expectedVersionNumber, $releaseAt->utc()));
    }

    private function schedule(ActorData $actor, int $versionId, int $expectedVersionNumber, CarbonImmutable $releaseAt): ResultVersionData
    {
        $version = ResultVersion::query()->lockForUpdate()->find($versionId);

        if (! $version instanceof ResultVersion) {
            throw NotFoundException::for('result');
        }

        if ($version->version_number !== $expectedVersionNumber) {
            throw VersionConflictException::versionChanged($version->version_number, $version->state);
        }

        if (! $this->isWithheld($version)) {
            throw VersionConflictException::stateNotAllowed($version->version_number, $version->state);
        }

        $before = $this->auditor->lifecycle($version);

        $version->release_at = $releaseAt;
        $version->save();

        $this->auditor->changed(
            AuditAction::ResultReleaseScheduled,
            $actor,
            $version,
            $this->events->find($version->event_id)?->editionId,
            $before,
            $this->auditor->lifecycle($version),
        );

        return $this->reader->get($version->id);
    }

    private function isWithheld(ResultVersion $version): bool
    {
        return $version->round_id === null
            && in_array($version->state, [VersionState::Approved, VersionState::Locked], true)
            && $version->release_at === null
            && $version->published_at === null;
    }
}
