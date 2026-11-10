<?php

declare(strict_types=1);

use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\Enums\StandingView;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Exceptions\PhotosPendingException;
use App\Features\Verification\Exceptions\ScopeMismatchException;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\FailingAuditRecorder;
use App\Features\Verification\Tests\Support\Problems;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use Carbon\CarbonImmutable;
use Database\Factories\DecisionFactory;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

function verificationApproveAction(): ApproveResultAction
{
    return resolve(ApproveResultAction::class);
}

it('approves a result, releases it after the edition delay and makes it the official one', function (): void {
    Event::fake([ResultApproved::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $versionId);

    $approved = verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1));

    expect($approved->state)->toBe(VersionState::Approved);
    expect($approved->approvedAt?->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
    expect($approved->releaseAt?->toIso8601String())->toBe('2026-12-14T08:00:00+00:00');
    expect($approved->publishedAt)->toBeNull();
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($versionId);
    expect(Claim::query()->count())->toBe(0);

    $decisions = Decision::query()->orderBy('id')->get();

    expect($decisions->map(static fn (Decision $decision): VerificationDecision => $decision->decision)->all())
        ->toBe([VerificationDecision::Opened, VerificationDecision::Approved]);

    $approval = Decision::query()->where('decision', VerificationDecision::Approved->value)->sole();

    expect($approval->from_state)->toBe(VersionState::UnderReview);
    expect($approval->to_state)->toBe(VersionState::Approved);
    expect($approval->decided_by)->toBe($tabulator->id);

    expect(AuditRows::actions())->toBe(['result.opened', 'result.approved', 'event.updated', 'standings.recomputed', 'standings.recomputed']);

    Event::assertDispatched(
        ResultApproved::class,
        static fn (ResultApproved $dispatched): bool => $dispatched->versionId === $versionId
            && $dispatched->approvedByUserId === $tabulator->id
            && $dispatched->eventId === $event->eventId
            && $dispatched->editionId === $event->editionId
            && $dispatched->releaseAt?->toIso8601String() === '2026-12-14T08:00:00+00:00'
            && $dispatched->corrected === false
            && $dispatched->roundId === null,
    );
});

it('recomputes the official standings so the approved ranking counts', function (): void {
    $event = VerificationWorld::event(entries: 3);
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $versionId);

    verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1));

    $standings = resolve(StandingsQuery::class);

    expect($standings->latest($event->editionId, StandingView::Official))->not->toBeNull();
    expect($standings->latest($event->editionId, StandingView::Projected))->not->toBeNull();
});

it('uses the release delay of the event when it has one and the edition default otherwise', function (?int $override, int $editionDelay, string $expected): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $editionId = VerificationWorld::activeEdition($editionDelay);
    $event = VerificationWorld::event($editionId, releaseDelayOverride: $override);
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $versionId);

    $approved = verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1));

    expect($approved->releaseAt?->toIso8601String())->toBe($expected);
})->with([
    'edition default' => [null, 90, '2026-12-14T07:30:00+00:00'],
    'event override longer' => [240, 90, '2026-12-14T10:00:00+00:00'],
    'event override shorter' => [15, 90, '2026-12-14T06:15:00+00:00'],
    'event override of zero releases at once' => [0, 90, '2026-12-14T06:00:00+00:00'],
]);

it('withholds a final ranking from publication when the tabulator unticks publish', function (): void {
    Event::fake([ResultApproved::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event(entries: 3);
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $versionId);

    $approved = verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1, publish: false));

    expect($approved->state)->toBe(VersionState::Approved);
    expect($approved->approvedAt?->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
    expect($approved->releaseAt)->toBeNull();
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($versionId);
    expect(resolve(StandingsQuery::class)->latest($event->editionId, StandingView::Official))->not->toBeNull();

    $audit = AuditRows::all('result.approved');

    expect($audit[0]['after'])->toHaveKey('release_at', null);

    Event::assertDispatched(ResultApproved::class, static fn (ResultApproved $dispatched): bool => $dispatched->versionId === $versionId && ! $dispatched->releaseAt instanceof CarbonImmutable);
});

it('ignores the publish choice for a round result, which is never public', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event, roundId: $roundId);
    VerificationWorld::open($tabulator, $versionId);

    $approved = verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1, publish: false));

    expect($approved->releaseAt?->toIso8601String())->toBe('2026-12-14T08:00:00+00:00');
});

it('points the round at a round result and leaves the final ranking and the standings alone', function (): void {
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event, roundId: $roundId);
    VerificationWorld::open($tabulator, $versionId);

    $approved = verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1));

    expect($approved->roundId)->toBe($roundId);
    expect(VerificationWorld::roundOfficialVersion($roundId))->toBe($versionId);
    expect(VerificationWorld::officialVersion($event->eventId))->toBeNull();
    expect(VerificationWorld::standingsComputed($event->editionId))->toBeFalse();
    expect(AuditRows::actions())->toBe(['result.opened', 'result.approved', 'round.updated']);
});

it('refuses a round result whose round belongs to another event and changes nothing', function (): void {
    $event = VerificationWorld::event();
    $other = VerificationWorld::event();
    $foreignRound = VerificationWorld::round($other->eventId);
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event, roundId: $foreignRound);
    VerificationWorld::open($tabulator, $versionId);

    $exception = Thrown::by(fn (): ResultVersionData => verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1)), ScopeMismatchException::class);

    expect($exception->problemType()->status())->toBe(422);
    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');
    expect(VerificationWorld::roundOfficialVersion($foreignRound))->toBeNull();
    expect(Claim::query()->count())->toBe(1);
    expect(Decision::query()->count())->toBe(1);
});

it('makes a member wait while another member holds the claim and lets the holder through', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $holder = Users::tabulator();
    $other = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($holder, $versionId);
    $clock->advance('+5 minutes');

    Thrown::by(fn (): ResultVersionData => verificationApproveAction()->execute($other, new ApproveResultData($versionId, 1)), ClaimHeldException::class);

    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');
    expect(verificationApproveAction()->execute($holder, new ApproveResultData($versionId, 1))->state)->toBe(VersionState::Approved);
});

it('lets any COA member approve once the claim has expired', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $holder = Users::tabulator();
    $other = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($holder, $versionId);
    $clock->advance('+10 minutes');

    $approved = verificationApproveAction()->execute($other, new ApproveResultData($versionId, 1));

    expect($approved->state)->toBe(VersionState::Approved);
    expect(Claim::query()->count())->toBe(0);
    expect(Decision::query()->where('decision', VerificationDecision::Approved->value)->sole()->decided_by)->toBe($other->id);
});

it('waits for the score-sheet photos unless a waiver exists', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event, photosExpected: 2);
    VerificationWorld::open($tabulator, $versionId);
    VerificationWorld::attach($versionId, 1);

    $exception = Thrown::by(fn (): ResultVersionData => verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1)), PhotosPendingException::class);

    expect(Problems::errors($exception))->toHaveKey('photos');
    expect($exception->problemType()->status())->toBe(422);
    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');

    VerificationWorld::attach($versionId, 1);

    expect(verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1))->state)->toBe(VersionState::Approved);
});

it('approves without the photos once COA waived them', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event, photosExpected: 3);
    VerificationWorld::open($tabulator, $versionId);
    DecisionFactory::new()->forVersion($versionId)->photoWaived('The sheet photo was lost in the rain.')->createOne();

    expect(verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1))->state)->toBe(VersionState::Approved);
});

it('shows the second member the current state when the result was already handled', function (): void {
    $event = VerificationWorld::event();
    $first = Users::tabulator();
    $second = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($first, $versionId);
    verificationApproveAction()->execute($first, new ApproveResultData($versionId, 1));

    $exception = Thrown::by(fn (): ResultVersionData => verificationApproveAction()->execute($second, new ApproveResultData($versionId, 1)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'approved']);
    expect(Decision::query()->where('decision', VerificationDecision::Approved->value)->count())->toBe(1);
    expect(AuditRows::all('result.approved'))->toHaveCount(1);
});

it('answers with the newest version when the expected number is stale', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    VerificationWorld::version($event, VersionState::Rejected);
    $second = VerificationWorld::version($event, number: 2);
    VerificationWorld::open($tabulator, $second, 2);

    $exception = Thrown::by(fn (): ResultVersionData => verificationApproveAction()->execute($tabulator, new ApproveResultData($second, 1)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 2, 'state' => 'under_review']);
});

it('refuses to approve a result nobody opened', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    $exception = Thrown::by(fn (): ResultVersionData => verificationApproveAction()->execute(Users::tabulator(), new ApproveResultData($versionId, 1)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'submitted']);
});

it('refuses every actor but a COA member and writes a denied attempt', function (string $name): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $versionId);

    Thrown::by(fn (): ResultVersionData => verificationApproveAction()->execute(Users::named($name), new ApproveResultData($versionId, 1)), ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['reason'])->toBe('verification.approve');
    expect($denied[0]['subject_id'])->toBe($versionId);
    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');
    expect(VerificationWorld::officialVersion($event->eventId))->toBeNull();
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);

it('rolls everything back when the last step fails', function (): void {
    Event::fake([ResultApproved::class]);
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $versionId);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::StandingsRecomputed));

    expect(fn (): ResultVersionData => verificationApproveAction()->execute($tabulator, new ApproveResultData($versionId, 1)))->toThrow(RuntimeException::class);

    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');
    expect(VerificationWorld::officialVersion($event->eventId))->toBeNull();
    expect(VerificationWorld::standingsComputed($event->editionId))->toBeFalse();
    expect(Claim::query()->count())->toBe(1);
    expect(Decision::query()->count())->toBe(1);
    expect(AuditRows::actions())->toBe(['result.opened']);
    Event::assertNotDispatched(ResultApproved::class);
});
