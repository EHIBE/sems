<?php

declare(strict_types=1);

use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Models\EventEntry;
use App\Features\Health\Events\AdminAlertRaised;
use App\Features\Judging\Events\TabulationBlocked;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\Plans;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\Standings\Events\DeductionReported;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Events\ResultCorrected;
use App\Features\Verification\Events\ResultOpenedForReview;
use Carbon\CarbonImmutable;

it('words a submitted result for staff and confirms it to the volunteer', function (): void {
    $world = MatrixWorld::create();

    $plans = Plans::compose($world->event('result_submitted'));

    $staff = Plans::message($plans, 'tabulator');
    expect($staff->type)->toBe(NotificationType::ResultSubmitted);
    expect($staff->summary)->toBe('Basketball final ranking submitted.');
    expect($staff->status)->toBe('Submitted');
    expect($staff->eventName)->toBe('Basketball');
    expect($staff->category)->toBe('Sports');
    expect($staff->editionId)->toBe($world->editionId);
    expect(Plans::message($plans, 'volunteer')->summary)->toBe('Your final ranking for Basketball was received.');
});

it('names the version when a result was submitted again', function (): void {
    $world = MatrixWorld::create();
    $event = new ResultSubmitted($world->editionId, $world->eventId, 9, MatrixWorld::VERSION_ID, 2, $world->owner, 40);

    $plans = Plans::compose($event);

    expect(Plans::message($plans, 'tabulator')->summary)->toBe('Basketball round result submitted (version 2).');
    expect(Plans::message($plans, 'volunteer')->summary)->toBe('Your round result for Basketball was received (version 2).');
});

it('shows the claimant to COA only when a result goes under review', function (): void {
    $world = MatrixWorld::create();

    $plans = Plans::compose($world->event('result_opened_for_review'));

    expect(Plans::message($plans, 'tabulator')->summary)->toMatch('/^Basketball final ranking is under review by .+\.$/');
    expect(Plans::message($plans, 'publication')->summary)->toBe('Basketball final ranking is under review.');
    expect(Plans::message($plans, 'volunteer')->summary)->toBe('Basketball final ranking is under review.');
    expect(Plans::message($plans, 'tabulator')->status)->toBe('Under review');
});

it('tells the volunteers assigned to the event only when the version has no owner', function (): void {
    $world = MatrixWorld::create();

    $plans = Plans::compose($world->event('result_opened_for_review_unowned'));

    expect(Plans::message($plans, 'assigned_volunteers')->summary)->toBe('Basketball final ranking is under review.');
    expect(array_map(static fn (PlannedNotification $plan): string => $plan->audience->group->value, $plans))->not->toContain('volunteer');
});

it('falls back to COA when the claimant is unknown', function (): void {
    $world = MatrixWorld::create();
    $event = new ResultOpenedForReview($world->editionId, $world->eventId, null, MatrixWorld::VERSION_ID, 1, 999999);

    expect(Plans::message(Plans::compose($event), 'tabulator')->summary)->toBe('Basketball final ranking is under review by COA.');
});

it('announces the public release time of a verified final ranking in Asia/Manila', function (): void {
    $world = MatrixWorld::create();

    $message = Plans::message(Plans::compose($world->event('result_approved')), 'publication');

    expect($message->summary)->toBe('Basketball final ranking verified. Public release at 16:05.');
    expect($message->status)->toBe('Verified');
    expect($message->type)->toBe(NotificationType::ResultApproved);
});

it('adds the release date when the release falls on another day', function (): void {
    $world = MatrixWorld::create();
    $event = new ResultApproved($world->editionId, $world->eventId, null, MatrixWorld::VERSION_ID, 1, $world->tabulator, $world->owner, CarbonImmutable::parse('2026-12-15 08:05:00', 'UTC'), false);

    expect(Plans::message(Plans::compose($event), 'publication')->summary)->toBe('Basketball final ranking verified. Public release at 15 Dec, 16:05.');
});

it('says a withheld final ranking is not scheduled for public release', function (): void {
    $world = MatrixWorld::create();
    $event = new ResultApproved($world->editionId, $world->eventId, null, MatrixWorld::VERSION_ID, 1, $world->tabulator, $world->owner, null, false);

    expect(Plans::message(Plans::compose($event), 'publication')->summary)->toBe('Basketball final ranking verified. Not scheduled for public release.');
    expect(Plans::message(Plans::compose($event), 'volunteer')->summary)->toBe('Basketball final ranking verified. Not scheduled for public release.');
});

it('mentions a correction and leaves the release out for a round result', function (): void {
    $world = MatrixWorld::create();
    $corrected = new ResultApproved($world->editionId, $world->eventId, null, MatrixWorld::VERSION_ID, 3, $world->tabulator, $world->owner, CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'), true);
    $round = new ResultApproved($world->editionId, $world->eventId, 9, MatrixWorld::VERSION_ID, 1, $world->tabulator, $world->owner, CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'), false);

    expect(Plans::message(Plans::compose($corrected), 'publication')->summary)->toBe('Basketball final ranking verified after a correction. Public release at 16:05.');
    expect(Plans::message(Plans::compose($round), 'publication')->summary)->toBe('Basketball round result verified.');
});

it('gives the volunteer the reason of a correction and keeps it out of the staff notices', function (): void {
    $world = MatrixWorld::create();

    $plans = Plans::compose($world->event('result_corrected'));

    expect(Plans::message($plans, 'volunteer')->summary)->toBe('COA corrected your final ranking for Basketball. Reason: Rank 2 and rank 3 were swapped on the sheet.');
    expect(Plans::message($plans, 'organizer')->summary)->toBe('Basketball final ranking corrected by COA.');
    expect(Plans::message($plans, 'organizer')->status)->toBe('Corrected');
});

it('lists the change lines of a correction for the volunteer and keeps them out of the staff notices', function (): void {
    $world = MatrixWorld::create();
    $event = new ResultCorrected(
        $world->editionId,
        $world->eventId,
        null,
        MatrixWorld::VERSION_ID,
        2,
        $world->tabulator,
        $world->owner,
        'Rank 2 and rank 3 were swapped on the sheet.',
        ['BC: rank 2 -> 3', 'CEAT: rank 3 -> 2'],
    );

    $plans = Plans::compose($event);

    expect(Plans::message($plans, 'volunteer')->summary)->toBe('COA corrected your final ranking for Basketball. Changes: BC: rank 2 -> 3; CEAT: rank 3 -> 2. Reason: Rank 2 and rank 3 were swapped on the sheet.');
    expect(Plans::message($plans, 'tabulator')->summary)->toBe('Basketball final ranking corrected by COA.');
});

it('shows the first five change lines and counts the rest', function (): void {
    $world = MatrixWorld::create();
    $lines = ['A: rank 1 -> 2', 'B: rank 2 -> 1', 'C: rank 3 -> 4', 'D: rank 4 -> 3', 'E: rank 5 -> 6', 'F: rank 6 -> 5', 'G: rank 7 -> 8'];
    $event = new ResultCorrected($world->editionId, $world->eventId, null, MatrixWorld::VERSION_ID, 2, $world->tabulator, $world->owner, 'Fixed.', $lines);

    $summary = Plans::message(Plans::compose($event), 'volunteer')->summary;

    expect($summary)->toBe('COA corrected your final ranking for Basketball. Changes: A: rank 1 -> 2; B: rank 2 -> 1; C: rank 3 -> 4; D: rank 4 -> 3; E: rank 5 -> 6; and 2 more. Reason: Fixed.');
});

it('adds the overflow marker of the verification summary to the count of hidden lines', function (): void {
    $world = MatrixWorld::create();
    $lines = ['A: rank 1 -> 2', 'B: rank 2 -> 1', 'C: rank 3 -> 4', 'D: rank 4 -> 3', 'E: rank 5 -> 6', 'F: rank 6 -> 5', 'and 4 more'];
    $event = new ResultCorrected($world->editionId, $world->eventId, null, MatrixWorld::VERSION_ID, 2, $world->tabulator, $world->owner, 'Fixed.', $lines);

    $summary = Plans::message(Plans::compose($event), 'volunteer')->summary;

    expect($summary)->toContain('E: rank 5 -> 6; and 5 more.');
});

it('gives the volunteer the reason of a rejection and keeps it out of the staff notices', function (): void {
    $world = MatrixWorld::create();

    $plans = Plans::compose($world->event('result_rejected'));

    expect(Plans::message($plans, 'volunteer')->summary)->toBe('Your final ranking for Basketball was rejected. Reason: The photo of the score sheet is unreadable.');
    expect(Plans::message($plans, 'publication')->summary)->toBe('Basketball final ranking rejected.');
    expect(Plans::message($plans, 'publication')->status)->toBe('Rejected');
});

it('trims a long reason to the excerpt limit', function (): void {
    $world = MatrixWorld::create();
    $event = new ResultCorrected($world->editionId, $world->eventId, null, MatrixWorld::VERSION_ID, 2, $world->tabulator, $world->owner, str_repeat('word ', 80));

    $summary = Plans::message(Plans::compose($event), 'volunteer')->summary;

    expect(mb_strlen($summary))->toBeLessThan(260);
    expect($summary)->toEndWith('...');
});

it('words the staff feed for a reopened and a locked result', function (): void {
    $world = MatrixWorld::create();

    expect(Plans::message(Plans::compose($world->event('result_reopened')), 'publication')->summary)->toBe('Basketball final ranking reopened by COA.');
    expect(Plans::message(Plans::compose($world->event('result_reopened')), 'publication')->summary)->not->toContain('referee protest');

    $locked = Plans::message(Plans::compose($world->event('result_locked')), 'publication');
    expect($locked->summary)->toBe('Basketball results locked.');
    expect($locked->status)->toBe('Verified');
});

it('tells COA about late evidence', function (): void {
    $world = MatrixWorld::create();

    $message = Plans::message(Plans::compose($world->event('late_evidence')), 'tabulator');

    expect($message->summary)->toBe('A late photo was attached to the Basketball result.');
    expect($message->type)->toBe(NotificationType::ResultLateEvidence);
});

it('names the team of a reported forfeit', function (): void {
    $world = MatrixWorld::create();

    $plans = Plans::compose($world->event('forfeit_reported'));

    expect(Plans::message($plans, 'tabulator')->summary)->toBe('Forfeit reported for BC in Basketball.');
    expect(Plans::message($plans, 'volunteer')->summary)->toBe('Your forfeit report for BC in Basketball was received.');
});

it('tells COA alone which team an SSG deduction report names, for how many points and under which article', function (): void {
    $world = MatrixWorld::create();
    $teamId = EventEntry::query()->findOrFail($world->entryId)->team_id;

    $plans = Plans::compose(new DeductionReported($world->editionId, $world->eventId, $teamId, 21, 25, 'Art. IV, Sec. 2'));

    expect(Plans::message($plans, 'tabulator')->summary)->toBe('Deduction report for BC in Basketball: 2.5 points, Art. IV, Sec. 2.')
        ->and(Plans::message($plans, 'tabulator')->type)->toBe(NotificationType::DeductionReported)
        ->and(Plans::message($plans, 'tabulator')->url)->toEndWith('/tabulator/deduction-reports')
        ->and(array_map(static fn (PlannedNotification $plan): string => $plan->audience->group->value, $plans))->toBe(['tabulator']);
});

it('shows the lock progress to staff and only the own lock to the judge', function (): void {
    $world = MatrixWorld::create();

    $plans = Plans::compose($world->event('judge_round_locked'));

    expect(Plans::message($plans, 'tabulator')->summary)->toBe('Basketball: 2 of 5 judges have locked their scores.');
    expect(Plans::message($plans, 'judge')->summary)->toBe('Your scores for Basketball are locked.');
    expect(Plans::message($plans, 'judge')->summary)->not->toMatch('/\d/');
});

it('words a tabulated round, a tabulated final ranking and a blocked tabulation', function (): void {
    $world = MatrixWorld::create();

    expect(Plans::message(Plans::compose($world->event('round_tabulated')), 'tabulator')->summary)->toBe('Basketball round tabulated and sent for review.');
    expect(Plans::message(Plans::compose($world->event('tabulation_blocked')), 'organizer')->summary)->toBe('Basketball could not be tabulated: the judging method is not set.');
    expect(Plans::message(Plans::compose($world->event('round_tabulated')), 'tabulator')->summary)->not->toMatch('/\d/');
});

it('keeps an unknown tabulation block reason out of the notice', function (): void {
    $world = MatrixWorld::create();
    $event = new TabulationBlocked($world->editionId, $world->eventId, 9, 'SQLSTATE[23000]: secret detail');

    $summary = Plans::message(Plans::compose($event), 'organizer')->summary;

    expect($summary)->toBe('Basketball could not be tabulated: the round could not be tabulated.');
});

it('tells the judge about an unlock without the reason', function (): void {
    $world = MatrixWorld::create();

    $plans = Plans::compose($world->event('judge_unlocked'));

    expect(Plans::message($plans, 'judge')->summary)->toBe('Your round for Basketball was unlocked. You can change your scores again.');
    expect(Plans::message($plans, 'tabulator')->summary)->toBe("A judge's round for Basketball was unlocked.");
    expect(Plans::message($plans, 'judge')->summary)->not->toContain('pressed lock');
    expect(Plans::message($plans, 'tabulator')->summary)->not->toContain('pressed lock');
});

it('words a changed schedule with the new and the old placement in Asia/Manila', function (): void {
    $world = MatrixWorld::create();

    $message = Plans::message(Plans::compose($world->event('schedule_changed')), 'assigned_volunteers');

    expect($message->summary)->toBe('Basketball was rescheduled to Mon 14 Dec, 15:30 at Covered Court. It was Mon 14 Dec, 10:00 at Gymnasium.');
    expect($message->status)->toBe('Rescheduled');
});

it('falls back to a plain notice when the new placement cannot be read', function (): void {
    $world = MatrixWorld::create();
    $event = new ScheduleChanged($world->editionId, $world->eventId, 3, $world->organizer, [], ['venue' => 'Covered Court', 'starts_at' => 'not a date']);

    expect(Plans::message(Plans::compose($event), 'organizer')->summary)->toBe('Basketball schedule changed.');
});

it('words a public release and counts the results', function (): void {
    $world = MatrixWorld::create();

    $message = Plans::message(Plans::compose($world->event('release_completed')), 'organizer');

    expect($message->summary)->toBe('Public ranking updated: 3 results released.');
    expect($message->eventName)->toBeNull();
    expect($message->category)->toBeNull();
    expect($message->occurredAt->toIso8601String())->toBe('2026-12-14T16:05:00+08:00');

    $single = new ReleaseCompleted($world->editionId, 5, 1, CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'));

    expect(Plans::message(Plans::compose($single), 'organizer')->summary)->toBe('Public ranking updated: 1 result released.');
});

it('sends nothing for a release that released no result', function (): void {
    $world = MatrixWorld::create();
    $nothing = new ReleaseCompleted($world->editionId, 5, 0, CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'));

    expect(Plans::compose($nothing))->toBe([]);
});

it('words the queue age alert for SSG and COA', function (): void {
    $world = MatrixWorld::create();

    $message = Plans::message(Plans::compose($world->event('queue_age_exceeded')), 'tabulator');

    expect($message->summary)->toBe('Verification queue: the oldest result has waited 42 minutes (limit 30).');
    expect($message->status)->toBe('Overdue');
    expect($message->eventName)->toBeNull();
});

it('words a system alert for JPG with the severity as the status', function (): void {
    $world = MatrixWorld::create();

    $message = Plans::message(Plans::compose($world->event('health_alert')), 'admin');

    expect($message->summary)->toBe('The public release is 7 minutes late.');
    expect($message->status)->toBe('Warning');
    expect($message->editionId)->toBeNull();
    expect($message->type)->toBe(NotificationType::HealthAlert);
});

it('trims a long system alert to the limit', function (): void {
    MatrixWorld::create();
    $event = new AdminAlertRaised('failed_jobs', 'critical', str_repeat('The queue is stuck. ', 40));

    $message = Plans::message(Plans::compose($event), 'admin');

    expect(mb_strlen($message->summary))->toBeLessThanOrEqual(280);
    expect($message->status)->toBe('Critical');
});

it('stamps every notice with the clock time in Asia/Manila', function (): void {
    $world = MatrixWorld::create();

    $message = Plans::message(Plans::compose($world->event('result_submitted')), 'tabulator');

    expect($message->occurredAt->toIso8601String())->toBe('2026-12-14T14:00:00+08:00');
});

it('points every group to the page of its own surface', function (string $case, string $group, string $path): void {
    $world = MatrixWorld::create();

    $message = Plans::message(Plans::compose($world->event($case)), $group);

    expect($message->url)->toBe(url(str_replace('%EVENT%', (string) $world->eventId, $path)));
})->with([
    'tabulator review' => ['result_approved', 'tabulator', '/tabulator/review/41'],
    'organizer monitor' => ['result_approved', 'organizer', '/organizer/result-monitor'],
    'publication feed' => ['result_approved', 'publication', '/publication/result-feed'],
    'volunteer event' => ['result_approved', 'volunteer', '/volunteer/events/%EVENT%'],
    'tabulator queue' => ['queue_age_exceeded', 'tabulator', '/tabulator/queue'],
    'tabulator judging' => ['judge_round_locked', 'tabulator', '/tabulator/judging-progress'],
    'judge round' => ['judge_round_locked', 'judge', '/judge/rounds/9'],
    'organizer calendar' => ['schedule_changed', 'organizer', '/organizer/sessions-calendar'],
    'publication standings' => ['release_completed', 'publication', '/publication/standings'],
    'admin home' => ['health_alert', 'admin', '/admin'],
]);

it('names the subject of each notice for the delivery log', function (string $case, string $group, string $subject): void {
    $world = MatrixWorld::create();

    $plan = Plans::plan(Plans::compose($world->event($case)), $group);

    $expected = match ($subject) {
        'version' => MatrixWorld::VERSION_ID,
        'event' => $world->eventId,
        'assignment' => $world->judgeAssignment,
        'forfeit_report' => 12,
        'snapshot_version' => 4,
        default => null,
    };

    expect($plan->subjectId)->toBe($expected);
})->with([
    'submitted' => ['result_submitted', 'tabulator', 'version'],
    'under review' => ['result_opened_for_review', 'publication', 'version'],
    'approved' => ['result_approved', 'volunteer', 'version'],
    'corrected' => ['result_corrected', 'organizer', 'version'],
    'rejected' => ['result_rejected', 'tabulator', 'version'],
    'reopened' => ['result_reopened', 'publication', 'version'],
    'locked' => ['result_locked', 'publication', 'version'],
    'late evidence' => ['late_evidence', 'tabulator', 'version'],
    'forfeit' => ['forfeit_reported', 'tabulator', 'forfeit_report'],
    'round locked for staff' => ['judge_round_locked', 'tabulator', 'assignment'],
    'round locked for the judge' => ['judge_round_locked', 'judge', 'assignment'],
    'unlocked' => ['judge_unlocked', 'tabulator', 'assignment'],
    'tabulated' => ['round_tabulated', 'tabulator', 'version'],
    'blocked' => ['tabulation_blocked', 'organizer', 'event'],
    'schedule' => ['schedule_changed', 'organizer', 'event'],
    'release' => ['release_completed', 'organizer', 'snapshot_version'],
    'queue age' => ['queue_age_exceeded', 'tabulator', 'version'],
    'alert' => ['health_alert', 'admin', 'none'],
]);
