<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Events\VolunteerAssignmentChanged;
use App\Features\Health\Events\AdminAlertRaised;
use App\Features\Judging\Events\JudgeRoundLocked;
use App\Features\Judging\Events\JudgeUnlocked;
use App\Features\Judging\Events\RoundTabulated;
use App\Features\Judging\Events\TabulationBlocked;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Support\Composers\HelpDeskComposer;
use App\Features\Notifications\Support\Composers\JudgingComposer;
use App\Features\Notifications\Support\Composers\OperationsComposer;
use App\Features\Notifications\Support\Composers\ResultComposer;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\Settings\Events\HelpTicketAnswered;
use App\Features\Settings\Events\HelpTicketOpened;
use App\Features\Standings\Events\DeductionReported;
use App\Features\Submissions\Events\ForfeitReported;
use App\Features\Submissions\Events\LateEvidenceAttached;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Verification\Events\QueueAgeExceeded;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Events\ResultCorrected;
use App\Features\Verification\Events\ResultLocked;
use App\Features\Verification\Events\ResultOpenedForReview;
use App\Features\Verification\Events\ResultRejected;
use App\Features\Verification\Events\ResultReopened;

final readonly class NotificationComposer
{
    public function __construct(
        private ResultComposer $results,
        private JudgingComposer $judging,
        private OperationsComposer $operations,
        private HelpDeskComposer $helpDesk,
    ) {}

    /**
     * @return list<PlannedNotification>
     */
    public function compose(object $event): array
    {
        return match (true) {
            $event instanceof ResultSubmitted => $this->results->submitted($event),
            $event instanceof ResultOpenedForReview => $this->results->underReview($event),
            $event instanceof ResultApproved => $this->results->approved($event),
            $event instanceof ResultCorrected => $this->results->corrected($event),
            $event instanceof ResultRejected => $this->results->rejected($event),
            $event instanceof ResultReopened => $this->results->reopened($event),
            $event instanceof ResultLocked => $this->results->locked($event),
            $event instanceof LateEvidenceAttached => $this->results->lateEvidence($event),
            $event instanceof ForfeitReported => $this->results->forfeitReported($event),
            $event instanceof DeductionReported => $this->operations->deductionReported($event),
            $event instanceof JudgeRoundLocked => $this->judging->roundLocked($event),
            $event instanceof RoundTabulated => $this->judging->tabulated($event),
            $event instanceof TabulationBlocked => $this->judging->blocked($event),
            $event instanceof JudgeUnlocked => $this->judging->unlocked($event),
            $event instanceof ScheduleChanged => $this->operations->scheduleChanged($event),
            $event instanceof ReleaseCompleted => $this->operations->releaseCompleted($event),
            $event instanceof QueueAgeExceeded => $this->operations->queueAgeExceeded($event),
            $event instanceof AdminAlertRaised => $this->operations->healthAlert($event),
            $event instanceof VolunteerAssignmentChanged => $this->operations->assignmentChanged($event),
            $event instanceof HelpTicketOpened => $this->helpDesk->opened($event),
            $event instanceof HelpTicketAnswered => $this->helpDesk->answered($event),
            default => [],
        };
    }
}
