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

final class NotifiedEvents
{
    /**
     * @return list<class-string>
     */
    public static function classes(): array
    {
        return [
            ResultSubmitted::class,
            ForfeitReported::class,
            DeductionReported::class,
            LateEvidenceAttached::class,
            ResultOpenedForReview::class,
            ResultApproved::class,
            ResultCorrected::class,
            ResultRejected::class,
            ResultReopened::class,
            ResultLocked::class,
            QueueAgeExceeded::class,
            JudgeRoundLocked::class,
            RoundTabulated::class,
            JudgeUnlocked::class,
            TabulationBlocked::class,
            ScheduleChanged::class,
            ReleaseCompleted::class,
            AdminAlertRaised::class,
            VolunteerAssignmentChanged::class,
            HelpTicketOpened::class,
            HelpTicketAnswered::class,
        ];
    }
}
