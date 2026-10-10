<?php

declare(strict_types=1);

use App\Features\Notifications\Support\NotificationComposer;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Events\ResultRejected;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;

/**
 * @return array<string, list<int>>
 */
function notificationsMatrixExpectation(MatrixWorld $world, string $case): array
{
    $everyone = [
        'ssg' => [$world->ssg],
        'coa' => [$world->coa],
        'tvp' => [$world->tvp],
        'jpg' => [$world->jpg],
        'volunteer' => [$world->owner],
        'assigned_volunteers' => [$world->owner, $world->assigned],
        'judge' => [$world->judgeAssignment],
        'assigned_judges' => [$world->judgeAssignment],
    ];

    $groups = [
        'result_submitted' => ['ssg', 'coa', 'tvp', 'volunteer'],
        'result_opened_for_review' => ['coa', 'tvp', 'volunteer'],
        'result_opened_for_review_unowned' => ['coa', 'tvp', 'assigned_volunteers'],
        'result_approved' => ['ssg', 'coa', 'tvp', 'volunteer'],
        'result_corrected' => ['ssg', 'coa', 'tvp', 'volunteer'],
        'result_rejected' => ['ssg', 'coa', 'tvp', 'volunteer'],
        'result_reopened' => ['ssg', 'coa', 'tvp'],
        'result_locked' => ['ssg', 'coa', 'tvp'],
        'late_evidence' => ['coa'],
        'forfeit_reported' => ['ssg', 'coa', 'tvp', 'volunteer'],
        'judge_round_locked' => ['ssg', 'coa', 'tvp', 'judge'],
        'round_tabulated' => ['ssg', 'coa', 'tvp'],
        'tabulation_blocked' => ['ssg', 'coa'],
        'judge_unlocked' => ['ssg', 'coa', 'judge'],
        'schedule_changed' => ['ssg', 'coa', 'tvp', 'assigned_volunteers', 'assigned_judges'],
        'release_completed' => ['ssg', 'coa', 'tvp'],
        'queue_age_exceeded' => ['ssg', 'coa'],
        'health_alert' => ['jpg'],
    ][$case];

    $expected = [];

    foreach ($groups as $group) {
        $expected[$group] = $everyone[$group];
    }

    ksort($expected);

    return $expected;
}

it('addresses every event to the groups and users of the docs recipient matrix and nobody else', function (string $case): void {
    $world = MatrixWorld::create();

    $plans = resolve(NotificationComposer::class)->compose($world->event($case));

    expect(MatrixWorld::audiences($plans))->toBe(notificationsMatrixExpectation($world, $case));
})->with([
    'result_submitted',
    'result_opened_for_review',
    'result_opened_for_review_unowned',
    'result_approved',
    'result_corrected',
    'result_rejected',
    'result_reopened',
    'result_locked',
    'late_evidence',
    'forfeit_reported',
    'judge_round_locked',
    'round_tabulated',
    'tabulation_blocked',
    'judge_unlocked',
    'schedule_changed',
    'release_completed',
    'queue_age_exceeded',
    'health_alert',
]);

it('keeps a volunteer who is not assigned to the event out of every notification', function (string $case): void {
    $world = MatrixWorld::create();

    $plans = resolve(NotificationComposer::class)->compose($world->event($case));
    $reached = [];

    foreach ($plans as $plan) {
        array_push($reached, ...$plan->audience->userIds);
    }

    expect($reached)->not->toContain($world->bystander);
    expect($reached)->not->toContain($world->assignedElsewhere);
})->with([
    'result_submitted',
    'result_opened_for_review',
    'result_opened_for_review_unowned',
    'result_approved',
    'schedule_changed',
    'forfeit_reported',
    'judge_round_locked',
]);

it('gives a judge only notices about the work of that judge', function (string $case, string $allowed): void {
    $world = MatrixWorld::create();

    $plans = resolve(NotificationComposer::class)->compose($world->event($case));
    $judgeGroups = [];

    foreach ($plans as $plan) {
        if ($plan->audience->group->isJudge()) {
            $judgeGroups[] = $plan->audience->group->value;
            expect($plan->audience->judgeAssignmentIds)->not->toContain($world->otherJudgeAssignment);
        }
    }

    expect($judgeGroups)->toBe($allowed === '' ? [] : explode(',', $allowed));
})->with([
    'a result is approved' => ['result_approved', ''],
    'a round is tabulated' => ['round_tabulated', ''],
    'a round is locked' => ['judge_round_locked', 'judge'],
    'a round is unlocked' => ['judge_unlocked', 'judge'],
    'the schedule changes' => ['schedule_changed', 'assigned_judges'],
    'a release is done' => ['release_completed', ''],
]);

it('sends no notification for an edition that no longer exists', function (): void {
    $world = MatrixWorld::create();
    $event = new ResultApproved(
        editionId: 987654,
        eventId: $world->eventId,
        roundId: null,
        versionId: MatrixWorld::VERSION_ID,
        versionNumber: 1,
        approvedByUserId: $world->coa,
        volunteerUserId: $world->owner,
        releaseAt: CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'),
        corrected: false,
    );

    expect(resolve(NotificationComposer::class)->compose($event))->toBe([]);
});

it('leaves a deactivated volunteer out of the assigned and of the owner notices', function (): void {
    $world = MatrixWorld::create();
    $inactive = NotificationWorld::inactiveVolunteerAssignedTo($world->eventId);

    $scheduled = MatrixWorld::audiences(resolve(NotificationComposer::class)->compose($world->event('schedule_changed')));
    $owned = MatrixWorld::audiences(resolve(NotificationComposer::class)->compose(new ResultApproved(
        editionId: $world->editionId,
        eventId: $world->eventId,
        roundId: null,
        versionId: MatrixWorld::VERSION_ID,
        versionNumber: 1,
        approvedByUserId: $world->coa,
        volunteerUserId: $inactive,
        releaseAt: CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'),
        corrected: false,
    )));

    expect($scheduled['assigned_volunteers'])->toBe([$world->owner, $world->assigned]);
    expect(array_keys($owned))->toBe(['coa', 'ssg', 'tvp']);
});

it('treats an owner who is not a volunteer as no owner', function (): void {
    $world = MatrixWorld::create();
    $staffId = NotificationWorld::user(Role::CoaMember);
    $event = new ResultRejected(
        editionId: $world->editionId,
        eventId: $world->eventId,
        roundId: null,
        versionId: MatrixWorld::VERSION_ID,
        versionNumber: 1,
        rejectedByUserId: $world->coa,
        volunteerUserId: $staffId,
        reason: 'The photo of the score sheet is unreadable.',
    );

    $groups = MatrixWorld::audiences(resolve(NotificationComposer::class)->compose($event));

    expect(array_keys($groups))->toBe(['coa', 'ssg', 'tvp']);
});

it('ignores a domain event it does not know', function (): void {
    MatrixWorld::create();

    expect(resolve(NotificationComposer::class)->compose(new stdClass))->toBe([]);
});
