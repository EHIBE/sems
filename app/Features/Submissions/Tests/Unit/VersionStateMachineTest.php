<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\RevisionKind;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;

it('allows each transition only from the states of the transition table', function (VersionTransition $transition, string $allowed): void {
    $actual = implode(',', array_map(static fn (VersionState $state): string => $state->value, $transition->allowedFrom()));

    expect($actual)->toBe($allowed);
})->with([
    'open (T2)' => [VersionTransition::Open, 'submitted'],
    'release the claim (T3)' => [VersionTransition::Release, 'under_review'],
    'approve (T4)' => [VersionTransition::Approve, 'under_review'],
    'reject (T6)' => [VersionTransition::Reject, 'submitted,under_review'],
    'lock (T8)' => [VersionTransition::Lock, 'approved'],
    'approve a revision (T10)' => [VersionTransition::ApproveRevision, 'reopened'],
    'discard a reopen (T11)' => [VersionTransition::Discard, 'reopened'],
    'supersede (T12 to T14)' => [VersionTransition::Supersede, 'submitted,under_review,approved,locked'],
]);

it('moves each transition to the state it names', function (VersionTransition $transition, VersionState $target): void {
    expect($transition->target())->toBe($target);
})->with([
    [VersionTransition::Open, VersionState::UnderReview],
    [VersionTransition::Release, VersionState::Submitted],
    [VersionTransition::Approve, VersionState::Approved],
    [VersionTransition::Reject, VersionState::Rejected],
    [VersionTransition::Lock, VersionState::Locked],
    [VersionTransition::ApproveRevision, VersionState::Approved],
    [VersionTransition::Discard, VersionState::Discarded],
    [VersionTransition::Supersede, VersionState::Superseded],
]);

it('never leaves a terminal history state', function (VersionState $state): void {
    foreach (VersionTransition::cases() as $transition) {
        expect($transition->allowedFrom())->not->toContain($state);
    }
})->with([VersionState::Rejected, VersionState::Superseded, VersionState::Discarded, VersionState::Draft]);

it('classifies the states the review and the standings care about', function (): void {
    expect(VersionState::Approved->isOfficial())->toBeTrue()
        ->and(VersionState::Locked->isOfficial())->toBeTrue()
        ->and(VersionState::Reopened->isOfficial())->toBeFalse()
        ->and(VersionState::Submitted->isAwaitingReview())->toBeTrue()
        ->and(VersionState::UnderReview->isAwaitingReview())->toBeTrue()
        ->and(VersionState::Rejected->isAwaitingReview())->toBeFalse()
        ->and(VersionState::Superseded->isHistory())->toBeTrue()
        ->and(VersionState::Discarded->isHistory())->toBeTrue();
});

it('targets approved for a correction and reopened for a reopen', function (): void {
    expect(RevisionKind::Corrected->target())->toBe(VersionState::Approved)
        ->and(RevisionKind::Reopened->target())->toBe(VersionState::Reopened);
});
