<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Submissions\Exceptions\IdempotencyKeyReusedException;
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
use App\Features\Submissions\Support\SubmissionPreconditions;
use App\Features\Submissions\Support\SubmittedContent;
use App\Features\Submissions\Support\VersionAuditor;
use App\Features\Submissions\Support\VersionSuperseder;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(SubmissionAbilities::SUBMIT)]
final readonly class SubmitResultAction
{
    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private SubmissionsAccess $access,
        private SubmissionPreconditions $preconditions,
        private ResultContentValidator $validator,
        private ScopeStatus $scope,
        private ResultVersionWriter $writer,
        private ResultVersionReader $reader,
        private VersionAuditor $auditor,
        private VersionSuperseder $superseder,
        private Dispatcher $dispatcher,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, NewResultData $input): ResultVersionData
    {
        $this->authorizer->authorize($actor, 'submit', ResultVersion::class, AuditSubject::ResultVersion, SubmissionAbilities::SUBMIT);

        $replayed = $this->replayed($actor, $input);

        if ($replayed instanceof ResultVersionData) {
            return $replayed;
        }

        $event = $this->preconditions->check($actor, $input->eventId, $input->roundId);

        $this->validator->validate($event, $input->roundId, $input->entries, $input->remarks, $input->photosExpected);

        try {
            return $this->database->transaction(fn (): ResultVersionData => $this->submit($actor, $input, $event));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            return $this->afterRace($actor, $input, $event, $uniqueConstraintViolationException);
        }
    }

    private function replayed(ActorData $actor, NewResultData $input): ?ResultVersionData
    {
        if ($input->clientUuid === null) {
            return null;
        }

        $existing = $this->reader->findByClientUuid($input->clientUuid);

        if (! $existing instanceof ResultVersionData) {
            return null;
        }

        $isSame = $existing->createdBy === $this->access->userId($actor)
            && SubmittedContent::matches($existing, $input->eventId, $input->roundId, $input->entries, $input->remarks, $input->photosExpected);

        return $isSame ? $existing : throw IdempotencyKeyReusedException::withDifferentContent();
    }

    private function submit(ActorData $actor, NewResultData $input, EventData $event): ResultVersionData
    {
        $replaced = $this->replaceable($actor, $this->scope->blocking($event->id, $input->roundId));

        $version = $this->writer->write(
            new NewVersionValues(
                eventId: $event->id,
                roundId: $input->roundId,
                state: VersionState::Submitted,
                corrected: false,
                clientUuid: $input->clientUuid,
                createdBy: $this->access->userId($actor),
                remarks: $input->remarks,
                clientCreatedAt: $input->clientCreatedAt,
                photosExpected: $input->photosExpected,
                reopenedFromId: null,
                submittedAt: $this->clock->now(),
            ),
            $input->entries,
        );

        if ($replaced instanceof ResultVersion) {
            $this->superseder->supersede($actor, $replaced, $version, $event->editionId);
        }

        $this->auditor->created(AuditAction::ResultSubmitted, $actor, $version, $event->editionId, $input->entries);

        $this->dispatcher->dispatch(new ResultSubmitted(
            editionId: $event->editionId,
            eventId: $event->id,
            roundId: $input->roundId,
            versionId: $version->id,
            versionNumber: $version->version_number,
            submittedByUserId: $this->access->userId($actor),
            supersededVersionId: $replaced?->id,
        ));

        return $this->reader->get($version->id);
    }

    /**
     * @param  list<ResultVersion>  $blocking
     */
    private function replaceable(ActorData $actor, array $blocking): ?ResultVersion
    {
        if ($blocking === []) {
            return null;
        }

        $newest = $blocking[0];

        if ($this->access->isSystem($actor) && count($blocking) === 1 && $newest->state->isAwaitingReview()) {
            return $newest;
        }

        throw VersionConflictException::scopeTaken($newest->version_number, $newest->state);
    }

    private function afterRace(ActorData $actor, NewResultData $input, EventData $event, UniqueConstraintViolationException $exception): ResultVersionData
    {
        $replayed = $this->replayed($actor, $input);

        if ($replayed instanceof ResultVersionData) {
            return $replayed;
        }

        $current = $this->scope->current($event->id, $input->roundId);

        if ($current instanceof ResultVersion) {
            throw VersionConflictException::scopeTaken($current->version_number, $current->state);
        }

        throw $exception;
    }
}
