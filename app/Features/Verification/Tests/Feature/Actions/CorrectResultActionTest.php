<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\CorrectResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\CorrectResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultCorrected;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Exceptions\PhotosPendingException;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\FailingAuditRecorder;
use App\Features\Verification\Tests\Support\Problems;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use Database\Factories\DecisionFactory;
use Database\Factories\ForfeitReportFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

const VERIFICATION_CORRECTION_REASON = 'The sheet photo shows CEAT finished first.';

function verificationCorrectAction(): CorrectResultAction
{
    return resolve(CorrectResultAction::class);
}

it('approves a corrected copy, supersedes the original and makes the copy official', function (): void {
    Event::fake([ResultCorrected::class]);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $volunteerId = VerificationWorld::volunteerId();
    $original = VerificationWorld::version($event, createdBy: $volunteerId);
    VerificationWorld::open($tabulator, $original);

    $corrected = verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON));

    expect($corrected->versionNumber)->toBe(2);
    expect($corrected->state)->toBe(VersionState::Approved);
    expect($corrected->corrected)->toBeTrue();
    expect($corrected->releaseAt?->toIso8601String())->toBe('2026-12-14T08:00:00+00:00');
    expect(VerificationWorld::stateOf($original))->toBe('superseded');
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($corrected->id);
    expect(Claim::query()->count())->toBe(0);

    $ranks = [];

    foreach ($corrected->entries as $entry) {
        $ranks[$entry->eventEntryId] = $entry->rank;
    }

    expect($ranks[$ceat])->toBe(1);
    expect($ranks[$bc])->toBe(2);
    expect($ranks[$ceas])->toBe(3);

    Event::assertDispatched(
        ResultCorrected::class,
        static fn (ResultCorrected $dispatched): bool => $dispatched->versionId === $corrected->id
            && $dispatched->versionNumber === 2
            && $dispatched->correctedByUserId === $tabulator->id
            && $dispatched->volunteerUserId === $volunteerId
            && $dispatched->reason === VERIFICATION_CORRECTION_REASON
            && $dispatched->eventId === $event->eventId,
    );
});

it('withholds a corrected final ranking from publication when the tabulator unticks publish', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);

    $corrected = verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON, publish: false));

    expect($corrected->state)->toBe(VersionState::Approved);
    expect($corrected->approvedAt)->not->toBeNull();
    expect($corrected->releaseAt)->toBeNull();
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($corrected->id);
});

it('lists what the correction changed, by team code and without any volunteer name', function (): void {
    Event::fake([ResultCorrected::class]);
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $volunteer = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Volunteer']);
    $original = VerificationWorld::version($event, createdBy: $volunteer->id);
    $tabulator = Users::tabulator();
    VerificationWorld::open($tabulator, $original);

    verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON));

    Event::assertDispatched(
        ResultCorrected::class,
        static fn (ResultCorrected $dispatched): bool => $dispatched->changes === ['BC: rank 1 -> 2', 'CEAT: rank 2 -> 1']
            && ! str_contains(implode(' ', $dispatched->changes), 'Vic'),
    );
});

it('describes a forfeit, a disqualification, a no show and a score change', function (): void {
    Event::fake([ResultCorrected::class]);
    $event = VerificationWorld::event(entries: 5);
    [$bc, $ceat, $ceas, $shs, $chs] = $event->entryIds;
    $original = VerificationWorld::version($event, entries: [
        ['event_entry_id' => $bc, 'rank' => 1, 'raw_score' => '78.000'],
        ['event_entry_id' => $ceat, 'rank' => 2],
        ['event_entry_id' => $ceas, 'rank' => 3],
        ['event_entry_id' => $shs, 'rank' => 4],
        ['event_entry_id' => $chs, 'rank' => 5],
    ]);
    $tabulator = Users::tabulator();
    VerificationWorld::open($tabulator, $original);
    $entries = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, 80500),
        new ResultEntryData($ceat, EntryStatus::Forfeit, null, null),
        new ResultEntryData($ceas, EntryStatus::Disqualified, null, null),
        new ResultEntryData($shs, EntryStatus::NoShow, null, null),
        new ResultEntryData($chs, EntryStatus::Competing, 2, null),
    ];

    verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, $entries, VERIFICATION_CORRECTION_REASON));

    Event::assertDispatched(
        ResultCorrected::class,
        static fn (ResultCorrected $dispatched): bool => $dispatched->changes === [
            'BC: score 78.000 -> 80.500',
            'CEAT: marked forfeit',
            'CEAS: marked disqualified',
            'SHS: marked no show',
            'CHS: rank 5 -> 2',
        ],
    );
});

it('keeps at most ten lines of changes and counts the rest', function (): void {
    Event::fake([ResultCorrected::class]);
    $event = VerificationWorld::event(entries: 12);
    $original = VerificationWorld::version($event);
    $tabulator = Users::tabulator();
    VerificationWorld::open($tabulator, $original);

    verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking(...array_reverse($event->entryIds)), VERIFICATION_CORRECTION_REASON));

    Event::assertDispatched(
        ResultCorrected::class,
        static fn (ResultCorrected $dispatched): bool => count($dispatched->changes) === 11
            && $dispatched->changes[0] === 'BC: rank 1 -> 12'
            && $dispatched->changes[9] === 'XE: rank 10 -> 3'
            && $dispatched->changes[10] === 'and 2 more',
    );
});

it('records the decisions of the correction and the superseded original', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);

    $corrected = verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON));

    $approved = Decision::query()->where('result_version_id', $corrected->id)->sole();
    $superseded = Decision::query()->where('result_version_id', $original)->where('decision', VerificationDecision::Superseded->value)->sole();

    expect($approved->decision)->toBe(VerificationDecision::CorrectedApproved);
    expect($approved->decided_by)->toBe($tabulator->id);
    expect($approved->from_state)->toBe(VersionState::UnderReview);
    expect($approved->to_state)->toBe(VersionState::Approved);
    expect($approved->reason)->toBe(VERIFICATION_CORRECTION_REASON);
    expect($superseded->decided_by)->toBeNull();
    expect($superseded->from_state)->toBe(VersionState::UnderReview);
    expect($superseded->to_state)->toBe(VersionState::Superseded);
    expect(Decision::query()->count())->toBe(3);
});

it('stores the before and after entries in the audit row of the correction', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);

    $corrected = verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON));

    $audit = AuditRows::all('result.corrected');

    expect($audit)->toHaveCount(1);
    expect($audit[0]['reason'])->toBe(VERIFICATION_CORRECTION_REASON);
    expect($audit[0]['subject_id'])->toBe($corrected->id);
    expect($audit[0]['edition_id'])->toBe($event->editionId);
    expect($audit[0]['before'])->not->toBeNull();
    expect($audit[0]['after'])->not->toBeNull();
    expect(AuditRows::actions())->toBe(['result.opened', 'result.superseded', 'result.corrected', 'event.updated', 'standings.recomputed', 'standings.recomputed']);
});

it('corrects a round result and points the round without touching the standings', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $roundId = VerificationWorld::round($event->eventId);
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event, roundId: $roundId);
    VerificationWorld::open($tabulator, $original);

    $corrected = verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON));

    expect($corrected->roundId)->toBe($roundId);
    expect(VerificationWorld::roundOfficialVersion($roundId))->toBe($corrected->id);
    expect(VerificationWorld::officialVersion($event->eventId))->toBeNull();
    expect(VerificationWorld::standingsComputed($event->editionId))->toBeFalse();
});

it('asks for a reason of at least ten characters', function (?string $reason): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);

    $exception = Thrown::by(
        fn (): ResultVersionData => verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), $reason)),
        InvalidDecisionException::class,
    );

    expect(Problems::errors($exception))->toHaveKey('reason');
    expect(VerificationWorld::stateOf($original))->toBe('under_review');
    expect(Decision::query()->count())->toBe(1);
})->with([
    'missing' => [null],
    'blank' => ['    '],
    'nine characters' => ['too short'],
    'too long' => [str_repeat('x', 1001)],
]);

it('accepts a reason of exactly ten characters', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);

    $corrected = verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), '  ten chars!  '));

    expect($corrected->state)->toBe(VersionState::Approved);
    expect(Decision::query()->where('result_version_id', $corrected->id)->sole()->reason)->toBe('ten chars!');
});

it('refuses a correction that changes nothing', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);

    $exception = Thrown::by(
        fn (): ResultVersionData => verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking(...$event->entryIds), VERIFICATION_CORRECTION_REASON)),
        InvalidDecisionException::class,
    );

    expect(Problems::errors($exception))->toHaveKey('entries');
    expect(VerificationWorld::stateOf($original))->toBe('under_review');
});

it('validates the corrected ranking exactly like a submission', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);
    $gap = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, null),
        new ResultEntryData($ceat, EntryStatus::Competing, 3, null),
        new ResultEntryData($ceas, EntryStatus::Competing, 4, null),
    ];

    $exception = Thrown::by(
        fn (): ResultVersionData => verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, $gap, VERIFICATION_CORRECTION_REASON)),
        InvalidResultException::class,
    );

    expect(Problems::errors($exception))->not->toBe([]);
    expect(VerificationWorld::stateOf($original))->toBe('under_review');
    expect(VerificationWorld::versionCount())->toBe(1);
    expect(Decision::query()->count())->toBe(1);
});

it('confirms the pending forfeit report of an entry that COA marks as forfeit', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $report = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($ceat)->createOne();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);
    $entries = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, null),
        new ResultEntryData($ceat, EntryStatus::Forfeit, null, null),
        new ResultEntryData($ceas, EntryStatus::Competing, 2, null),
    ];

    $corrected = verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, $entries, VERIFICATION_CORRECTION_REASON));

    expect(VerificationWorld::pendingForfeitIds($event->eventId))->not->toContain($report->id);
    expect(AuditRows::actions())->toContain('forfeit.confirmed');
    expect(Decision::query()->where('result_version_id', $corrected->id)->orderBy('id')->get()->map(static fn (Decision $decision): VerificationDecision => $decision->decision)->all())
        ->toBe([VerificationDecision::CorrectedApproved, VerificationDecision::ForfeitConfirmed]);
});

it('marks an entry as forfeit without a report and leaves other reports alone', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $unrelated = ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($bc)->createOne();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);
    $entries = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, null),
        new ResultEntryData($ceat, EntryStatus::Forfeit, null, null),
        new ResultEntryData($ceas, EntryStatus::Competing, 2, null),
    ];

    verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, $entries, VERIFICATION_CORRECTION_REASON));

    expect(VerificationWorld::pendingForfeitIds($event->eventId))->toContain($unrelated->id);
    expect(AuditRows::actions())->not->toContain('forfeit.confirmed');
});

it('audits every entry that COA disqualifies', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);
    $entries = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, null),
        new ResultEntryData($ceat, EntryStatus::Disqualified, null, null),
        new ResultEntryData($ceas, EntryStatus::Competing, 2, null),
    ];

    $corrected = verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, $entries, VERIFICATION_CORRECTION_REASON));

    $audit = AuditRows::all('entry.disqualified');

    expect($audit)->toHaveCount(1);
    expect($audit[0]['subject_type'])->toBe('result_version');
    expect($audit[0]['subject_id'])->toBe($corrected->id);
    expect($audit[0]['reason'])->toBe(VERIFICATION_CORRECTION_REASON);
    expect($audit[0]['before']['event_entry_id'] ?? null)->toBe($ceat);
    expect($audit[0]['before']['status'] ?? null)->toBe('competing');
    expect($audit[0]['after']['status'] ?? null)->toBe('disqualified');
    expect(Decision::query()->where('result_version_id', $corrected->id)->orderBy('id')->get()->map(static fn (Decision $decision): VerificationDecision => $decision->decision)->all())
        ->toBe([VerificationDecision::CorrectedApproved, VerificationDecision::Disqualified]);
});

it('does not audit a disqualification that was already in the submitted result', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event, entries: [
        ['event_entry_id' => $bc, 'rank' => 1],
        ['event_entry_id' => $ceat, 'status' => EntryStatus::Disqualified, 'rank' => null],
        ['event_entry_id' => $ceas, 'rank' => 2],
    ]);
    VerificationWorld::open($tabulator, $original);
    $entries = [
        new ResultEntryData($bc, EntryStatus::Competing, 2, null),
        new ResultEntryData($ceat, EntryStatus::Disqualified, null, null),
        new ResultEntryData($ceas, EntryStatus::Competing, 1, null),
    ];

    verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, $entries, VERIFICATION_CORRECTION_REASON));

    expect(AuditRows::all('entry.disqualified'))->toBe([]);
});

it('makes a member wait while another member holds the claim', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $original = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $original);

    Thrown::by(
        fn (): ResultVersionData => verificationCorrectAction()->execute(Users::tabulator(), new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON)),
        ClaimHeldException::class,
    );

    expect(VerificationWorld::stateOf($original))->toBe('under_review');
    expect(Claim::query()->count())->toBe(1);
});

it('waits for the photos of the original unless COA waived them', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event, photosExpected: 1);
    VerificationWorld::open($tabulator, $original);
    $input = new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON);

    Thrown::by(fn (): ResultVersionData => verificationCorrectAction()->execute($tabulator, $input), PhotosPendingException::class);

    DecisionFactory::new()->forVersion($original)->photoWaived('The photo is unreadable.')->createOne();

    expect(verificationCorrectAction()->execute($tabulator, $input)->state)->toBe(VersionState::Approved);
});

it('shows the second member that the result was already handled', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $first = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($first, $original);
    resolve(ApproveResultAction::class)->execute($first, new ApproveResultData($original, 1));

    $exception = Thrown::by(
        fn (): ResultVersionData => verificationCorrectAction()->execute(Users::tabulator(), new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON)),
        VersionConflictException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'approved']);
    expect(VerificationWorld::versionCount())->toBe(1);
});

it('refuses a result nobody opened', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $original = VerificationWorld::version($event);

    $exception = Thrown::by(
        fn (): ResultVersionData => verificationCorrectAction()->execute(Users::tabulator(), new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON)),
        VersionConflictException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'submitted']);
});

it('refuses every actor but a COA member and writes a denied attempt', function (string $name): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $original = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $original);

    Thrown::by(
        fn (): ResultVersionData => verificationCorrectAction()->execute(Users::named($name), new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON)),
        ForbiddenException::class,
    );

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['reason'])->toBe('verification.correct');
    expect(VerificationWorld::stateOf($original))->toBe('under_review');
    expect(VerificationWorld::versionCount())->toBe(1);
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);

it('rolls everything back when the last step fails', function (): void {
    Event::fake([ResultCorrected::class]);
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $original = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $original);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::StandingsRecomputed));

    expect(fn (): ResultVersionData => verificationCorrectAction()->execute($tabulator, new CorrectResultData($original, 1, VerificationWorld::ranking($ceat, $bc, $ceas), VERIFICATION_CORRECTION_REASON)))
        ->toThrow(RuntimeException::class);

    expect(VerificationWorld::stateOf($original))->toBe('under_review');
    expect(VerificationWorld::versionCount())->toBe(1);
    expect(VerificationWorld::officialVersion($event->eventId))->toBeNull();
    expect(Claim::query()->count())->toBe(1);
    expect(Decision::query()->count())->toBe(1);
    expect(AuditRows::actions())->toBe(['result.opened']);
    Event::assertNotDispatched(ResultCorrected::class);
});
