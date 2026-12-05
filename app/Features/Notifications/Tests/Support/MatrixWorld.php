<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Events\VolunteerAssignmentChanged;
use App\Features\Health\Events\AdminAlertRaised;
use App\Features\Judging\Events\JudgeRoundLocked;
use App\Features\Judging\Events\JudgeUnlocked;
use App\Features\Judging\Events\RoundTabulated;
use App\Features\Judging\Events\TabulationBlocked;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\PublicRanking\Events\ReleaseCompleted;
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
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

final readonly class MatrixWorld
{
    public const int VERSION_ID = 41;

    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $otherEventId,
        public int $tabulator,
        public int $organizer,
        public int $publication,
        public int $adminUser,
        public int $owner,
        public int $bystander,
        public int $assigned,
        public int $assignedElsewhere,
        public int $judgeAssignment,
        public int $otherJudgeAssignment,
        public int $entryId,
    ) {}

    public static function create(bool $rehearsal = false): self
    {
        NotificationWorld::freezeClock('2026-12-14 06:00:00');

        $editionId = NotificationWorld::edition($rehearsal);
        $eventId = NotificationWorld::event($editionId, 'Basketball', 'Sports');
        $otherEventId = NotificationWorld::event($editionId, 'Chess', 'Academics');
        $owner = NotificationWorld::volunteerAssignedTo($eventId);
        $judgeAssignment = 501;
        $otherJudgeAssignment = 502;

        NotificationWorld::seats(
            new FakeJudgeSeats()
                ->seat(NotificationWorld::judgeId(), $judgeAssignment, $eventId)
                ->seat(NotificationWorld::judgeId(), $otherJudgeAssignment, $otherEventId),
        );

        return new self(
            editionId: $editionId,
            eventId: $eventId,
            otherEventId: $otherEventId,
            tabulator: NotificationWorld::user(Role::Tabulator),
            organizer: NotificationWorld::user(Role::Organizer),
            publication: NotificationWorld::user(Role::Publication),
            adminUser: NotificationWorld::user(Role::Admin),
            owner: $owner,
            bystander: NotificationWorld::user(Role::Volunteer),
            assigned: NotificationWorld::volunteerAssignedTo($eventId),
            assignedElsewhere: NotificationWorld::volunteerAssignedTo($otherEventId),
            judgeAssignment: $judgeAssignment,
            otherJudgeAssignment: $otherJudgeAssignment,
            entryId: NotificationWorld::entry($eventId, 'BC'),
        );
    }

    public function event(string $case): object
    {
        $releaseAt = CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC');

        return match ($case) {
            'result_submitted' => new ResultSubmitted($this->editionId, $this->eventId, null, self::VERSION_ID, 1, $this->owner, null),
            'result_opened_for_review' => new ResultOpenedForReview($this->editionId, $this->eventId, null, self::VERSION_ID, 1, $this->tabulator, $this->owner),
            'result_opened_for_review_unowned' => new ResultOpenedForReview($this->editionId, $this->eventId, null, self::VERSION_ID, 1, $this->tabulator),
            'result_approved' => new ResultApproved($this->editionId, $this->eventId, null, self::VERSION_ID, 1, $this->tabulator, $this->owner, $releaseAt, false),
            'result_corrected' => new ResultCorrected($this->editionId, $this->eventId, null, self::VERSION_ID, 2, $this->tabulator, $this->owner, 'Rank 2 and rank 3 were swapped on the sheet.'),
            'result_rejected' => new ResultRejected($this->editionId, $this->eventId, null, self::VERSION_ID, 1, $this->tabulator, $this->owner, 'The photo of the score sheet is unreadable.'),
            'result_reopened' => new ResultReopened($this->editionId, $this->eventId, null, self::VERSION_ID, 3, $this->tabulator, 'A referee protest was upheld.'),
            'result_locked' => new ResultLocked($this->editionId, $this->eventId, self::VERSION_ID, $this->tabulator),
            'late_evidence' => new LateEvidenceAttached($this->editionId, $this->eventId, self::VERSION_ID, 77),
            'forfeit_reported' => new ForfeitReported($this->editionId, $this->eventId, 12, $this->entryId, $this->owner),
            'deduction_reported' => new DeductionReported($this->editionId, $this->eventId, 999, 21, 25, 'Art. IV, Sec. 2'),
            'judge_round_locked' => new JudgeRoundLocked($this->editionId, $this->eventId, 9, $this->judgeAssignment, 1, 2, 5),
            'round_tabulated' => new RoundTabulated($this->editionId, $this->eventId, 9, 31, self::VERSION_ID, false),
            'tabulation_blocked' => new TabulationBlocked($this->editionId, $this->eventId, 9, 'method_unset'),
            'judge_unlocked' => new JudgeUnlocked($this->editionId, $this->eventId, 9, $this->judgeAssignment, $this->tabulator, 'The judge pressed lock by mistake.'),
            'schedule_changed' => new ScheduleChanged(
                $this->editionId,
                $this->eventId,
                3,
                $this->organizer,
                ['venue_id' => 1, 'venue' => 'Gymnasium', 'starts_at' => '2026-12-14T02:00:00+00:00', 'ends_at' => null],
                ['venue_id' => 2, 'venue' => 'Covered Court', 'starts_at' => '2026-12-14T07:30:00+00:00', 'ends_at' => null],
            ),
            'release_completed' => new ReleaseCompleted($this->editionId, 4, 3, CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC')),
            'queue_age_exceeded' => new QueueAgeExceeded($this->editionId, self::VERSION_ID, 42, 30),
            'volunteer_assigned' => new VolunteerAssignmentChanged($this->editionId, $this->eventId, $this->owner, [], [], true, false),
            'volunteer_unassigned' => new VolunteerAssignmentChanged($this->editionId, $this->eventId, $this->owner, [], [], false, true),
            'health_alert' => new AdminAlertRaised('release_lag', 'warning', 'The public release is 7 minutes late.'),
            default => throw new InvalidArgumentException('Unknown case '.$case),
        };
    }

    /**
     * @param  list<PlannedNotification>  $plans
     * @return array<string, list<int>>
     */
    public static function audiences(array $plans): array
    {
        $groups = [];

        foreach ($plans as $plan) {
            $ids = $plan->audience->group->isJudge() ? $plan->audience->judgeAssignmentIds : $plan->audience->userIds;
            sort($ids);
            $groups[$plan->audience->group->value] = $ids;
        }

        ksort($groups);

        return $groups;
    }
}
