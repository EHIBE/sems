<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Actions\CreateRevisionAction;
use App\Features\Submissions\Actions\ResolveForfeitReportAction;
use App\Features\Submissions\Contracts\PendingForfeitReports;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\RevisionData;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Enums\RevisionKind;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\CorrectResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultCorrected;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\Claims;
use App\Features\Verification\Support\ConcurrencyGuard;
use App\Features\Verification\Support\CorrectionSummary;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\DisqualificationAudit;
use App\Features\Verification\Support\EntryChanges;
use App\Features\Verification\Support\OfficialScope;
use App\Features\Verification\Support\PhotoGuard;
use App\Features\Verification\Support\ReasonRule;
use App\Features\Verification\Support\ReleaseAt;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::CORRECT)]
final readonly class CorrectResultAction
{
    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private ConcurrencyGuard $concurrency,
        private Claims $claims,
        private PhotoGuard $photos,
        private ReleaseAt $releaseAt,
        private OfficialScope $official,
        private CreateRevisionAction $revisions,
        private ResolveForfeitReportAction $forfeits,
        private PendingForfeitReports $pendingForfeits,
        private DisqualificationAudit $disqualifications,
        private CorrectionSummary $summary,
        private DecisionRecorder $decisions,
        private Dispatcher $dispatcher,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, CorrectResultData $input): ResultVersionData
    {
        $userId = $this->authorizer->authorize($actor, 'correct', VerificationAbilities::CORRECT, AuditSubject::ResultVersion, $input->versionId);
        $reason = ReasonRule::required($input->reason, ReasonRule::CORRECT_MINIMUM);

        return $this->database->transaction(fn (): ResultVersionData => $this->correct($actor, $userId, $input, $reason));
    }

    private function correct(ActorData $actor, int $userId, CorrectResultData $input, string $reason): ResultVersionData
    {
        $source = $this->subjects->lockedVersion($input->versionId);
        $event = $this->subjects->event($source->eventId);

        $this->concurrency->ensure($source, $input->expectedVersionNumber, [VersionState::UnderReview]);
        $this->claims->ensureAvailableTo($source, $userId);
        $this->photos->ensureReady($source);

        if (EntryChanges::same($source->entries, $input->entries)) {
            throw InvalidDecisionException::nothingChanged();
        }

        $withheld = $this->releaseAt->isWithheld($source, $input->publish, $event);

        $corrected = $this->revisions->execute($actor, new RevisionData(
            sourceVersionId: $source->id,
            expectedVersionNumber: $input->expectedVersionNumber,
            kind: RevisionKind::Corrected,
            entries: $input->entries,
            remarks: $input->remarks,
            releaseAt: $withheld ? null : $this->releaseAt->for($event),
            reason: $reason,
            withheld: $withheld,
        ));

        $this->claims->drop($source->id);
        $this->official->adopt($actor, $corrected, $event->editionId);
        $this->confirmForfeits($actor, $source, $corrected);
        $disqualified = $this->disqualifications->record($actor, $event->editionId, $source, $corrected, $reason);
        $this->recordDecisions($userId, $source, $corrected, $reason, $disqualified);

        $this->dispatcher->dispatch(new ResultCorrected(
            editionId: $event->editionId,
            eventId: $event->id,
            roundId: $corrected->roundId,
            versionId: $corrected->id,
            versionNumber: $corrected->versionNumber,
            correctedByUserId: $userId,
            volunteerUserId: $source->createdBy,
            reason: $reason,
            changes: $this->summary->lines($event->id, $source->entries, $corrected->entries),
        ));

        return $corrected;
    }

    private function confirmForfeits(ActorData $actor, ResultVersionData $source, ResultVersionData $corrected): void
    {
        $forfeited = EntryChanges::becoming($source->entries, $corrected->entries, EntryStatus::Forfeit);

        if ($forfeited === []) {
            return;
        }

        foreach ($this->pendingForfeits->forEvents([$source->eventId])[$source->eventId] ?? [] as $report) {
            if (in_array($report->eventEntryId, $forfeited, true)) {
                $this->forfeits->execute($actor, $report->id, ForfeitReportStatus::Confirmed);
            }
        }
    }

    private function recordDecisions(int $userId, ResultVersionData $source, ResultVersionData $corrected, string $reason, bool $disqualified): void
    {
        $this->decisions->record($corrected->id, VerificationDecision::CorrectedApproved, $userId, VersionState::UnderReview, VersionState::Approved, $reason);

        if (EntryChanges::becoming($source->entries, $corrected->entries, EntryStatus::Forfeit) !== []) {
            $this->decisions->record($corrected->id, VerificationDecision::ForfeitConfirmed, $userId, null, null, $reason);
        }

        if ($disqualified) {
            $this->decisions->record($corrected->id, VerificationDecision::Disqualified, $userId, null, null, $reason);
        }

        $this->decisions->record($source->id, VerificationDecision::Superseded, null, VersionState::UnderReview, VersionState::Superseded, "Replaced by version {$corrected->versionNumber}.");
    }
}
