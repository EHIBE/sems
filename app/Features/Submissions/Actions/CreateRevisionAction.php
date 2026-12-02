<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\RevisionData;
use App\Features\Submissions\Enums\RevisionKind;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\Queries\ResultVersionReader;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Policies\SubmissionsAccess;
use App\Features\Submissions\Support\NewVersionValues;
use App\Features\Submissions\Support\ResultContentValidator;
use App\Features\Submissions\Support\ResultVersionWriter;
use App\Features\Submissions\Support\ScopeStatus;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Features\Submissions\Support\VersionAuditor;
use App\Features\Submissions\Support\VersionSuperseder;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(SubmissionAbilities::REVISE)]
final readonly class CreateRevisionAction
{
    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private SubmissionsAccess $access,
        private EventCatalog $events,
        private ResultContentValidator $validator,
        private ScopeStatus $scope,
        private ResultVersionWriter $writer,
        private ResultVersionReader $reader,
        private VersionAuditor $auditor,
        private VersionSuperseder $superseder,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, RevisionData $input): ResultVersionData
    {
        $this->authorizer->authorize($actor, 'revise', ResultVersion::class, AuditSubject::ResultVersion, SubmissionAbilities::REVISE, $input->sourceVersionId);

        if ($input->kind === RevisionKind::Corrected) {
            $this->guardCorrection($input);
        }

        return $this->database->transaction(fn (): ResultVersionData => $this->revise($actor, $input));
    }

    private function guardCorrection(RevisionData $input): void
    {
        if (! $input->withheld && ! $input->releaseAt instanceof CarbonImmutable) {
            throw InvalidResultException::releaseAtRequired();
        }

        if ($input->entries === []) {
            throw InvalidResultException::forField('entries', 'A correction needs the corrected entries.');
        }
    }

    private function revise(ActorData $actor, RevisionData $input): ResultVersionData
    {
        $source = ResultVersion::query()->with('entries')->lockForUpdate()->find($input->sourceVersionId);

        if (! $source instanceof ResultVersion) {
            throw NotFoundException::for('result');
        }

        $event = $this->events->find($source->event_id);

        if (! $event instanceof EventData) {
            throw NotFoundException::for('event');
        }

        $this->guard($source, $input);

        $sourceEntries = $this->reader->entries($source);
        $entries = $input->entries === [] ? $sourceEntries : $this->withSourcePeriods($input->entries, $sourceEntries);
        $remarks = $input->remarks ?? $source->remarks;

        if ($input->entries !== []) {
            $this->validator->validate($event, $source->round_id, $entries, $remarks, 0);
        }

        $before = [...$this->auditor->lifecycle($source), 'entries' => $this->auditor->entries($sourceEntries)];
        $version = $this->writer->write($this->values($actor, $input, $source, $remarks), $entries);

        if ($input->kind === RevisionKind::Corrected) {
            $this->superseder->supersede($actor, $source, $version, $event->editionId, $input->reason);
        }

        $this->auditor->created(
            $input->kind === RevisionKind::Corrected ? AuditAction::ResultCorrected : AuditAction::ResultReopened,
            $actor,
            $version,
            $event->editionId,
            $entries,
            $before,
            $input->reason,
        );

        return $this->reader->get($version->id);
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @param  array<int, ResultEntryData>  $sourceEntries
     * @return array<int, ResultEntryData> The corrected entries, keeping the period scores of the source when the correction gives none and both sides played
     */
    private function withSourcePeriods(array $entries, array $sourceEntries): array
    {
        if (array_any($entries, static fn (ResultEntryData $entry): bool => $entry->periodScores !== null || $entry->status !== EntryStatus::Competing)) {
            return $entries;
        }

        $periods = array_column(array_map(static fn (ResultEntryData $entry): array => [$entry->eventEntryId, $entry->periodScores], $sourceEntries), 1, 0);

        return array_map(static fn (ResultEntryData $entry): ResultEntryData => new ResultEntryData($entry->eventEntryId, $entry->status, $entry->rank, $entry->rawScoreThousandths, $periods[$entry->eventEntryId] ?? null), $entries);
    }

    private function guard(ResultVersion $source, RevisionData $input): void
    {
        if ($source->version_number !== $input->expectedVersionNumber) {
            $current = $this->scope->current($source->event_id, $source->round_id) ?? $source;

            throw VersionConflictException::versionChanged($current->version_number, $current->state);
        }

        if (! in_array($source->state, $this->sourceStates($input->kind), true)) {
            throw VersionConflictException::stateNotAllowed($source->version_number, $source->state);
        }

        if ($input->kind === RevisionKind::Reopened && $this->isBeingRevised($source)) {
            $current = $this->scope->current($source->event_id, $source->round_id) ?? $source;

            throw VersionConflictException::alreadyRevised($current->version_number, $current->state);
        }
    }

    private function isBeingRevised(ResultVersion $source): bool
    {
        return ResultVersion::inScope($source->event_id, $source->round_id)
            ->where('state', VersionState::Reopened->value)
            ->exists();
    }

    /**
     * @return list<VersionState>
     */
    private function sourceStates(RevisionKind $kind): array
    {
        return match ($kind) {
            RevisionKind::Corrected => [VersionState::UnderReview],
            RevisionKind::Reopened => [VersionState::Approved, VersionState::Locked],
        };
    }

    private function values(ActorData $actor, RevisionData $input, ResultVersion $source, ?string $remarks): NewVersionValues
    {
        $isCorrection = $input->kind === RevisionKind::Corrected;

        return new NewVersionValues(
            eventId: $source->event_id,
            roundId: $source->round_id,
            state: $input->kind->target(),
            corrected: $isCorrection,
            clientUuid: null,
            createdBy: $this->access->userId($actor),
            remarks: $remarks,
            clientCreatedAt: null,
            photosExpected: 0,
            reopenedFromId: $isCorrection ? null : $source->id,
            submittedAt: $source->submitted_at,
            approvedAt: $isCorrection ? $this->clock->now() : null,
            releaseAt: $isCorrection ? $input->releaseAt : null,
        );
    }
}
