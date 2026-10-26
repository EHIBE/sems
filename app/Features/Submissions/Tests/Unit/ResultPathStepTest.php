<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\ResultPathStep;
use App\Features\Submissions\Enums\VersionState;

it('places a result on the path from the states that exist', function (VersionState $state, bool $published, ?ResultPathStep $step): void {
    expect(ResultPathStep::of($state, $published))->toBe($step);
})->with([
    'submitted waits for verification' => [VersionState::Submitted, false, ResultPathStep::Verified],
    'under review waits for verification' => [VersionState::UnderReview, false, ResultPathStep::Verified],
    'approved and not yet published waits for release' => [VersionState::Approved, false, ResultPathStep::Released],
    'locked and not yet published waits for release' => [VersionState::Locked, false, ResultPathStep::Released],
    'approved and published is complete' => [VersionState::Approved, true, ResultPathStep::Complete],
    'locked and published is complete' => [VersionState::Locked, true, ResultPathStep::Complete],
    'rejected keeps its badge' => [VersionState::Rejected, false, null],
    'draft has no path' => [VersionState::Draft, false, null],
    'reopened has no path' => [VersionState::Reopened, false, null],
    'superseded has no path' => [VersionState::Superseded, false, null],
    'discarded has no path' => [VersionState::Discarded, false, null],
]);

it('names the three checkpoints in order', function (): void {
    expect(ResultPathStep::checkpoints())->toBe([1 => 'Sent', 2 => 'Verified', 3 => 'Released']);
});
