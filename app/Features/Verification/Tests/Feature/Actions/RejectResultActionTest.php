<?php

declare(strict_types=1);

use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\Actions\RejectResultAction;
use App\Features\Verification\DTOs\RejectResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultRejected;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\Problems;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

const VERIFICATION_REJECTION_REASON = 'The sheet and the entered ranks do not match.';

function verificationRejectAction(): RejectResultAction
{
    return resolve(RejectResultAction::class);
}

it('rejects a result under review, sends it back with the reason and drops the claim', function (): void {
    Event::fake([ResultRejected::class]);
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $volunteerId = VerificationWorld::volunteerId();
    $versionId = VerificationWorld::version($event, createdBy: $volunteerId);
    VerificationWorld::open($tabulator, $versionId);

    $rejected = verificationRejectAction()->execute($tabulator, new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON));

    expect($rejected->state)->toBe(VersionState::Rejected);
    expect(Claim::query()->count())->toBe(0);

    $decision = Decision::query()->where('decision', VerificationDecision::Rejected->value)->sole();

    expect($decision->reason)->toBe(VERIFICATION_REJECTION_REASON);
    expect($decision->decided_by)->toBe($tabulator->id);
    expect($decision->from_state)->toBe(VersionState::UnderReview);
    expect($decision->to_state)->toBe(VersionState::Rejected);

    $audit = AuditRows::all('result.rejected');

    expect($audit)->toHaveCount(1);
    expect($audit[0]['reason'])->toBe(VERIFICATION_REJECTION_REASON);

    Event::assertDispatched(
        ResultRejected::class,
        static fn (ResultRejected $dispatched): bool => $dispatched->volunteerUserId === $volunteerId
            && $dispatched->rejectedByUserId === $tabulator->id
            && $dispatched->reason === VERIFICATION_REJECTION_REASON
            && $dispatched->versionId === $versionId,
    );
});

it('rejects a result that is still in the queue without a claim', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    $rejected = verificationRejectAction()->execute(Users::tabulator(), new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON));

    expect($rejected->state)->toBe(VersionState::Rejected);

    $decision = Decision::query()->sole();

    expect($decision->from_state)->toBe(VersionState::Submitted);
});

it('rejects a round result too', function (): void {
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    $versionId = VerificationWorld::version($event, roundId: $roundId);

    $rejected = verificationRejectAction()->execute(Users::tabulator(), new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON));

    expect($rejected->roundId)->toBe($roundId);
    expect($rejected->state)->toBe(VersionState::Rejected);
});

it('asks for a reason of at least ten characters', function (?string $reason): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    $exception = Thrown::by(fn (): ResultVersionData => verificationRejectAction()->execute(Users::tabulator(), new RejectResultData($versionId, 1, $reason)), InvalidDecisionException::class);

    expect(Problems::errors($exception))->toHaveKey('reason');
    expect(VerificationWorld::stateOf($versionId))->toBe('submitted');
    expect(Decision::query()->count())->toBe(0);
})->with([
    'missing' => [null],
    'blank' => [''],
    'short' => ['no good'],
]);

it('makes a member wait while another member holds the claim', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $versionId);

    Thrown::by(fn (): ResultVersionData => verificationRejectAction()->execute(Users::tabulator(), new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON)), ClaimHeldException::class);

    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');
});

it('lets any member reject once the claim has expired', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $versionId);
    $clock->advance('+10 minutes');

    expect(verificationRejectAction()->execute(Users::tabulator(), new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON))->state)->toBe(VersionState::Rejected);
});

it('shows the second member that the result was already rejected', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    verificationRejectAction()->execute(Users::tabulator(), new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON));

    $exception = Thrown::by(fn (): ResultVersionData => verificationRejectAction()->execute(Users::tabulator(), new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'rejected']);
    expect(Decision::query()->count())->toBe(1);
});

it('refuses to reject an approved result', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, VersionState::Approved);

    $exception = Thrown::by(fn (): ResultVersionData => verificationRejectAction()->execute(Users::tabulator(), new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'approved']);
});

it('refuses every actor but a COA member and writes a denied attempt', function (string $name): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    Thrown::by(fn (): ResultVersionData => verificationRejectAction()->execute(Users::named($name), new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON)), ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['reason'])->toBe('verification.reject');
    expect(VerificationWorld::stateOf($versionId))->toBe('submitted');
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);

it('feeds the reason back to the volunteer through the rejection reasons contract', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $other = VerificationWorld::version($event, number: 2, createdBy: VerificationWorld::volunteerId());
    verificationRejectAction()->execute(Users::tabulator(), new RejectResultData($versionId, 1, VERIFICATION_REJECTION_REASON));

    expect(resolve(RejectionReasons::class)->forVersions([$versionId, $other]))->toBe([$versionId => VERIFICATION_REJECTION_REASON]);
});
