<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\DTOs\EditResultData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\IdempotencyKeyReusedException;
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
use App\Features\Submissions\Support\SubmissionPreconditions;
use App\Features\Submissions\Support\SubmittedContent;
use App\Features\Submissions\Support\VersionAuditor;
use App\Features\Submissions\Support\VersionSuperseder;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(SubmissionAbilities::EDIT)]
final readonly class EditResultAction
{
    public const string NOT_OWNER = 'submissions.not_owner';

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
        private SettingsReader $settings,
        private Dispatcher $dispatcher,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, EditResultData $input): ResultVersionData
    {
        $this->authorizer->authorize($actor, 'edit', ResultVersion::class, AuditSubject::ResultVersion, SubmissionAbilities::EDIT, $input->versionId);

        $source = $this->ownedVersion($actor, $input->versionId);

        $replayed = $this->replayed($actor, $input, $source);

        if ($replayed instanceof ResultVersionData) {
            return $replayed;
        }

        $event = $this->preconditions->check($actor, $source->event_id, $source->round_id);

        $this->validator->validate($event, $source->round_id, $input->entries, $input->remarks, $input->photosExpected);

        try {
            return $this->database->transaction(fn (): ResultVersionData => $this->edit($actor, $input, $event));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            return $this->afterRace($actor, $input, $source, $uniqueConstraintViolationException);
        }
    }

    private function ownedVersion(ActorData $actor, int $versionId): ResultVersion
    {
        $version = ResultVersion::query()->find($versionId, ['id', 'event_id', 'round_id', 'created_by']);

        if ($version instanceof ResultVersion && $version->isOwnedBy((int) $actor->id)) {
            return $version;
        }

        $this->authorizer->refuse($actor, AuditSubject::ResultVersion, $versionId, null, self::NOT_OWNER, NotFoundException::for('result'));
    }

    private function replayed(ActorData $actor, EditResultData $input, ResultVersion $source): ?ResultVersionData
    {
        if ($input->clientUuid === null) {
            return null;
        }

        $existing = $this->reader->findByClientUuid($input->clientUuid);

        if (! $existing instanceof ResultVersionData) {
            return null;
        }

        $isSame = $existing->createdBy === $this->access->userId($actor)
            && SubmittedContent::matches($existing, $source->event_id, $source->round_id, $input->entries, $input->remarks, $input->photosExpected);

        return $isSame ? $existing : throw IdempotencyKeyReusedException::withDifferentContent();
    }

    private function edit(ActorData $actor, EditResultData $input, EventData $event): ResultVersionData
    {
        $source = ResultVersion::query()->lockForUpdate()->findOrFail($input->versionId);

        $this->guardEditable($source, $input, $event);

        $version = $this->writer->write(
            new NewVersionValues(
                eventId: $source->event_id,
                roundId: $source->round_id,
                state: VersionState::Submitted,
                corrected: false,
                clientUuid: $input->clientUuid,
                createdBy: $source->created_by,
                remarks: $input->remarks,
                clientCreatedAt: $input->clientCreatedAt,
                photosExpected: $input->photosExpected,
                reopenedFromId: null,
                submittedAt: $this->clock->now(),
            ),
            $input->entries,
        );

        $this->superseder->supersede($actor, $source, $version, $event->editionId);
        $this->auditor->created(AuditAction::ResultSubmitted, $actor, $version, $event->editionId, $input->entries);

        $this->dispatcher->dispatch(new ResultSubmitted(
            editionId: $event->editionId,
            eventId: $event->id,
            roundId: $source->round_id,
            versionId: $version->id,
            versionNumber: $version->version_number,
            submittedByUserId: $this->access->userId($actor),
            supersededVersionId: $source->id,
        ));

        return $this->reader->get($version->id);
    }

    private function guardEditable(ResultVersion $source, EditResultData $input, EventData $event): void
    {
        if ($source->version_number !== $input->expectedVersionNumber) {
            $current = $this->currentOf($source);

            throw VersionConflictException::versionChanged($current->version_number, $current->state);
        }

        if ($source->state !== VersionState::Submitted) {
            $current = $this->currentOf($source);

            throw VersionConflictException::stateNotAllowed($current->version_number, $current->state);
        }

        $windowMinutes = $this->settings->integer(SettingKey::SubmissionsEditWindowMinutes, $event->editionId);

        if ($source->submitted_at === null || $this->clock->now()->greaterThan($source->submitted_at->addMinutes($windowMinutes))) {
            throw ForbiddenException::editWindowClosed();
        }
    }

    private function currentOf(ResultVersion $source): ResultVersion
    {
        return $this->scope->current($source->event_id, $source->round_id) ?? $source;
    }

    private function afterRace(ActorData $actor, EditResultData $input, ResultVersion $source, UniqueConstraintViolationException $exception): ResultVersionData
    {
        $replayed = $this->replayed($actor, $input, $source);

        if ($replayed instanceof ResultVersionData) {
            return $replayed;
        }

        $current = $this->scope->current($source->event_id, $source->round_id);

        if ($current instanceof ResultVersion) {
            throw VersionConflictException::versionChanged($current->version_number, $current->state);
        }

        throw $exception;
    }
}
