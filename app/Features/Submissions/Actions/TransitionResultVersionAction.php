<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\Queries\ResultVersionReader;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\ScopeStatus;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Features\Submissions\Support\VersionAuditor;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(SubmissionAbilities::TRANSITION)]
final readonly class TransitionResultVersionAction
{
    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private EventCatalog $events,
        private ScopeStatus $scope,
        private ResultVersionReader $reader,
        private VersionAuditor $auditor,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, TransitionData $input): ResultVersionData
    {
        $this->authorizer->authorize($actor, 'transition', ResultVersion::class, AuditSubject::ResultVersion, SubmissionAbilities::TRANSITION, $input->versionId);

        if ($this->needsRelease($input->transition) && ! $input->withheld && ! $input->releaseAt instanceof CarbonImmutable) {
            throw InvalidResultException::releaseAtRequired();
        }

        return $this->database->transaction(fn (): ResultVersionData => $this->apply($actor, $input));
    }

    private function apply(ActorData $actor, TransitionData $input): ResultVersionData
    {
        $version = ResultVersion::query()->lockForUpdate()->find($input->versionId);

        if (! $version instanceof ResultVersion) {
            throw NotFoundException::for('result');
        }

        $this->guard($version, $input);

        $before = $this->auditor->lifecycle($version);

        $version->state = $input->transition->target();
        $this->stamp($version, $input);
        $version->save();

        $this->auditor->changed(
            $this->auditAction($input->transition),
            $actor,
            $version,
            $this->events->find($version->event_id)?->editionId,
            $before,
            $this->auditor->lifecycle($version),
            $input->reason,
        );

        return $this->reader->get($version->id);
    }

    private function guard(ResultVersion $version, TransitionData $input): void
    {
        if ($version->version_number !== $input->expectedVersionNumber) {
            $current = $this->scope->current($version->event_id, $version->round_id) ?? $version;

            throw VersionConflictException::versionChanged($current->version_number, $current->state);
        }

        if (! in_array($version->state, $input->transition->allowedFrom(), true)) {
            throw VersionConflictException::stateNotAllowed($version->version_number, $version->state);
        }
    }

    private function stamp(ResultVersion $version, TransitionData $input): void
    {
        if ($this->needsRelease($input->transition)) {
            $version->approved_at = $this->clock->now()->utc();
            $version->release_at = $input->releaseAt?->utc();
        }

        if ($input->transition === VersionTransition::Lock) {
            $version->locked_at = $this->clock->now()->utc();
        }
    }

    private function needsRelease(VersionTransition $transition): bool
    {
        return $transition === VersionTransition::Approve || $transition === VersionTransition::ApproveRevision;
    }

    private function auditAction(VersionTransition $transition): AuditAction
    {
        return match ($transition) {
            VersionTransition::Open => AuditAction::ResultOpened,
            VersionTransition::Release => AuditAction::ResultClaimExpired,
            VersionTransition::Approve => AuditAction::ResultApproved,
            VersionTransition::Reject => AuditAction::ResultRejected,
            VersionTransition::Lock => AuditAction::ResultLocked,
            VersionTransition::ApproveRevision => AuditAction::ResultReopenApproved,
            VersionTransition::Discard => AuditAction::ResultReopenDiscarded,
            VersionTransition::Supersede => AuditAction::ResultSuperseded,
        };
    }
}
