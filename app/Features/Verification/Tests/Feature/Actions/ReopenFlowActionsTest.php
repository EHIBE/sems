<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\Contracts\ReleasableResults;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\ResultView;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\DiscardReopenAction;
use App\Features\Verification\Actions\ReopenResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\DiscardReopenData;
use App\Features\Verification\DTOs\ReopenResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Events\ResultReopened;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Exceptions\ScopeMismatchException;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\EventFixture;
use App\Features\Verification\Tests\Support\FailingAuditRecorder;
use App\Features\Verification\Tests\Support\Problems;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

const VERIFICATION_REOPEN_JUSTIFICATION = 'The sheet photo shows the ranks were swapped.';

function verificationReopenAction(): ReopenResultAction
{
    return resolve(ReopenResultAction::class);
}

/**
 * @return array{0: int, 1: int}
 */
function verificationOfficialFinal(EventFixture $event, VersionState $state = VersionState::Approved, ?int $createdBy = null): array
{
    $versionId = VerificationWorld::version($event, $state, createdBy: $createdBy);
    VerificationWorld::point($event->eventId, $versionId);

    return [$versionId, $event->eventId];
}

it('reopens an approved result as a copy and leaves the approved one official', function (): void {
    Event::fake([ResultReopened::class]);
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    [$official] = verificationOfficialFinal($event);

    $reopened = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    expect($reopened->versionNumber)->toBe(2);
    expect($reopened->state)->toBe(VersionState::Reopened);
    expect($reopened->reopenedFromId)->toBe($official);
    expect($reopened->entries)->toHaveCount(3);
    expect(VerificationWorld::stateOf($official))->toBe('approved');
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($official);

    $decision = Decision::query()->sole();

    expect($decision->result_version_id)->toBe($reopened->id);
    expect($decision->decision)->toBe(VerificationDecision::Reopened);
    expect($decision->from_state)->toBe(VersionState::Approved);
    expect($decision->to_state)->toBe(VersionState::Reopened);
    expect($decision->reason)->toBe(VERIFICATION_REOPEN_JUSTIFICATION);
    expect(AuditRows::actions())->toBe(['result.reopened']);
    expect(AuditRows::all('result.reopened')[0]['reason'])->toBe(VERIFICATION_REOPEN_JUSTIFICATION);

    Event::assertDispatched(
        ResultReopened::class,
        static fn (ResultReopened $dispatched): bool => $dispatched->versionId === $reopened->id
            && $dispatched->reopenedByUserId === $tabulator->id
            && $dispatched->reason === VERIFICATION_REOPEN_JUSTIFICATION
            && $dispatched->eventId === $event->eventId,
    );
});

it('reopens with the corrected entries when COA supplies them', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    [$official] = verificationOfficialFinal($event);

    $reopened = verificationReopenAction()->execute(Users::tabulator(), new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION, VerificationWorld::ranking($ceat, $bc, $ceas)));

    $ranks = [];

    foreach ($reopened->entries as $entry) {
        $ranks[$entry->eventEntryId] = $entry->rank;
    }

    expect($ranks[$ceat])->toBe(1);
    expect($ranks[$bc])->toBe(2);
});

it('unlocks the event when a locked result is reopened', function (): void {
    $event = VerificationWorld::event(locked: true);
    [$official] = verificationOfficialFinal($event, VersionState::Locked);

    $reopened = verificationReopenAction()->execute(Users::tabulator(), new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    expect($reopened->state)->toBe(VersionState::Reopened);
    expect(VerificationWorld::stateOf($official))->toBe('locked');
    expect(VerificationWorld::lockedAt($event->eventId))->toBeNull();
    expect(Decision::query()->sole()->from_state)->toBe(VersionState::Locked);
});

it('asks for a justification of at least twenty characters', function (?string $justification): void {
    $event = VerificationWorld::event();
    [$official] = verificationOfficialFinal($event);

    $exception = Thrown::by(fn (): ResultVersionData => verificationReopenAction()->execute(Users::tabulator(), new ReopenResultData($official, 1, $justification)), InvalidDecisionException::class);

    expect(Problems::errors($exception))->toHaveKey('justification');
    expect(VerificationWorld::versionCount())->toBe(1);
    expect(Decision::query()->count())->toBe(0);
})->with([
    'missing' => [null],
    'blank' => ['   '],
    'nineteen characters' => ['nineteen chars long'],
]);

it('accepts a justification of exactly twenty characters', function (): void {
    $event = VerificationWorld::event();
    [$official] = verificationOfficialFinal($event);

    $reopened = verificationReopenAction()->execute(Users::tabulator(), new ReopenResultData($official, 1, 'twenty characters!!!'));

    expect($reopened->state)->toBe(VersionState::Reopened);
});

it('refuses to reopen a result that is not approved or locked', function (VersionState $state): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, $state);

    $exception = Thrown::by(fn (): ResultVersionData => verificationReopenAction()->execute(Users::tabulator(), new ReopenResultData($versionId, 1, VERIFICATION_REOPEN_JUSTIFICATION)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => $state->value]);
    expect(VerificationWorld::versionCount())->toBe(1);
})->with([
    'submitted' => VersionState::Submitted,
    'under review' => VersionState::UnderReview,
    'rejected' => VersionState::Rejected,
    'superseded' => VersionState::Superseded,
]);

it('refuses a second reopen while a revision is open', function (): void {
    $event = VerificationWorld::event();
    [$official] = verificationOfficialFinal($event);
    verificationReopenAction()->execute(Users::tabulator(), new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    $exception = Thrown::by(fn (): ResultVersionData => verificationReopenAction()->execute(Users::tabulator(), new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION)), VersionConflictException::class);

    expect($exception->problemType()->status())->toBe(409);
    expect(VerificationWorld::versionCount())->toBe(2);
});

it('refuses every actor but a COA member to reopen', function (string $name): void {
    $event = VerificationWorld::event();
    [$official] = verificationOfficialFinal($event);

    Thrown::by(fn (): ResultVersionData => verificationReopenAction()->execute(Users::named($name), new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION)), ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['reason'])->toBe('verification.reopen');
    expect(VerificationWorld::versionCount())->toBe(1);
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);

it('approves the revision, supersedes the old official result and moves the pointer', function (): void {
    Event::fake([ResultApproved::class]);
    VerificationWorld::freezeClock('2026-12-14 10:00:00');
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $volunteerId = VerificationWorld::volunteerId();
    [$official] = verificationOfficialFinal($event, createdBy: $volunteerId);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION, VerificationWorld::ranking($ceat, $bc, $ceas)));

    $approved = resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($revision->id, 2));

    expect($approved->state)->toBe(VersionState::Approved);
    expect($approved->corrected)->toBeFalse();
    expect($approved->releaseAt?->toIso8601String())->toBe('2026-12-14T12:00:00+00:00');
    expect(VerificationWorld::stateOf($official))->toBe('superseded');
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($revision->id);

    $reopenApproved = Decision::query()->where('decision', VerificationDecision::ReopenApproved->value)->sole();
    $superseded = Decision::query()->where('decision', VerificationDecision::Superseded->value)->sole();

    expect($reopenApproved->result_version_id)->toBe($revision->id);
    expect($reopenApproved->decided_by)->toBe($tabulator->id);
    expect($reopenApproved->from_state)->toBe(VersionState::Reopened);
    expect($reopenApproved->to_state)->toBe(VersionState::Approved);
    expect($superseded->result_version_id)->toBe($official);
    expect($superseded->decided_by)->toBeNull();
    expect($superseded->from_state)->toBe(VersionState::Approved);
    expect($superseded->reason)->toBe('Replaced by version 2.');
    expect(AuditRows::actions())->toBe(['result.reopened', 'result.reopen_approved', 'result.superseded', 'event.updated', 'standings.recomputed', 'standings.recomputed']);

    Event::assertDispatched(
        ResultApproved::class,
        static fn (ResultApproved $dispatched): bool => $dispatched->versionId === $revision->id
            && $dispatched->volunteerUserId === $volunteerId
            && $dispatched->approvedByUserId === $tabulator->id
            && $dispatched->corrected === false,
    );
});

it('keeps the last published numbers public while a withheld revision waits', function (): void {
    VerificationWorld::freezeClock('2026-12-14 10:00:00');
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $tabulator = Users::tabulator();
    $official = VerificationWorld::version($event, VersionState::Approved, publishedAt: CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC'));
    VerificationWorld::point($event->eventId, $official);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION, VerificationWorld::ranking($ceat, $bc, $ceas)));

    $approved = resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($revision->id, 2, publish: false));

    $results = resolve(OfficialResults::class);

    expect($approved->releaseAt)->toBeNull();
    expect(VerificationWorld::stateOf($official))->toBe('superseded');
    expect($results->forEvents([$event->eventId], ResultView::Official)[$event->eventId]->versionId)->toBe($revision->id);
    expect($results->forEvents([$event->eventId], ResultView::Released)[$event->eventId]->versionId)->toBe($official);
    expect(resolve(ReleasableResults::class)->dueVersionIds($event->editionId, CarbonImmutable::parse('2026-12-15 10:00:00', 'UTC')))->toBe([]);
});

it('supersedes a locked official result when its revision is approved and keeps the event unlocked', function (): void {
    $event = VerificationWorld::event(locked: true);
    $tabulator = Users::tabulator();
    [$official] = verificationOfficialFinal($event, VersionState::Locked);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($revision->id, 2));

    expect(VerificationWorld::stateOf($official))->toBe('superseded');
    expect(VerificationWorld::stateOf($revision->id))->toBe('approved');
    expect(VerificationWorld::lockedAt($event->eventId))->toBeNull();
    expect(Decision::query()->where('decision', VerificationDecision::Superseded->value)->sole()->from_state)->toBe(VersionState::Locked);
});

it('approves the revision of a round result and moves the round pointer only', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $roundId = VerificationWorld::round($event->eventId);
    $official = VerificationWorld::version($event, VersionState::Approved, roundId: $roundId);
    VerificationWorld::pointRound($roundId, $official);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($revision->id, 2));

    expect(VerificationWorld::roundOfficialVersion($roundId))->toBe($revision->id);
    expect(VerificationWorld::officialVersion($event->eventId))->toBeNull();
    expect(VerificationWorld::standingsComputed($event->editionId))->toBeFalse();
    expect(VerificationWorld::stateOf($official))->toBe('superseded');
});

it('refuses to approve a revision whose scope points at a result of another event', function (): void {
    $event = VerificationWorld::event();
    $other = VerificationWorld::event();
    $tabulator = Users::tabulator();
    [$official] = verificationOfficialFinal($event);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));
    $foreign = VerificationWorld::version($other, VersionState::Approved);
    VerificationWorld::point($event->eventId, $foreign);

    Thrown::by(fn () => resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($revision->id, 2)), ScopeMismatchException::class);

    expect(VerificationWorld::stateOf($revision->id))->toBe('reopened');
    expect(VerificationWorld::stateOf($foreign))->toBe('approved');
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($foreign);
});

it('rolls the revision approval back when the standings cannot be recomputed', function (): void {
    Event::fake([ResultApproved::class]);
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    [$official] = verificationOfficialFinal($event);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));
    app()->instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::StandingsRecomputed));

    expect(fn () => resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($revision->id, 2)))->toThrow(RuntimeException::class);

    expect(VerificationWorld::stateOf($revision->id))->toBe('reopened');
    expect(VerificationWorld::stateOf($official))->toBe('approved');
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($official);
    expect(Decision::query()->count())->toBe(1);
    Event::assertNotDispatched(ResultApproved::class);
});

it('discards a reopened revision and leaves the approved result official', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    [$official] = verificationOfficialFinal($event);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    $discarded = resolve(DiscardReopenAction::class)->execute($tabulator, new DiscardReopenData($revision->id, 2, 'The reopen was a mistake.'));

    expect($discarded->state)->toBe(VersionState::Discarded);
    expect(VerificationWorld::stateOf($official))->toBe('approved');
    expect(VerificationWorld::officialVersion($event->eventId))->toBe($official);

    $decision = Decision::query()->where('decision', VerificationDecision::ReopenDiscarded->value)->sole();

    expect($decision->result_version_id)->toBe($revision->id);
    expect($decision->decided_by)->toBe($tabulator->id);
    expect($decision->from_state)->toBe(VersionState::Reopened);
    expect($decision->to_state)->toBe(VersionState::Discarded);
    expect($decision->reason)->toBe('The reopen was a mistake.');
    expect(AuditRows::actions())->toBe(['result.reopened', 'result.reopen_discarded']);
});

it('locks the event again when the discarded revision came from a locked result', function (): void {
    $event = VerificationWorld::event(locked: true);
    $tabulator = Users::tabulator();
    [$official] = verificationOfficialFinal($event, VersionState::Locked);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    expect(VerificationWorld::lockedAt($event->eventId))->toBeNull();

    resolve(DiscardReopenAction::class)->execute($tabulator, new DiscardReopenData($revision->id, 2, 'The reopen was a mistake.'));

    expect(VerificationWorld::lockedAt($event->eventId))->not->toBeNull();
});

it('keeps the event unlocked when the discarded revision came from an approved result', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    [$official] = verificationOfficialFinal($event);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    resolve(DiscardReopenAction::class)->execute($tabulator, new DiscardReopenData($revision->id, 2, 'The reopen was a mistake.'));

    expect(VerificationWorld::lockedAt($event->eventId))->toBeNull();
});

it('requires a reason to discard and only discards a reopened revision', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    [$official] = verificationOfficialFinal($event);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    $missing = Thrown::by(fn () => resolve(DiscardReopenAction::class)->execute($tabulator, new DiscardReopenData($revision->id, 2, '  ')), InvalidDecisionException::class);

    expect(Problems::errors($missing))->toHaveKey('reason');
    expect(VerificationWorld::stateOf($revision->id))->toBe('reopened');

    $approved = Thrown::by(fn () => resolve(DiscardReopenAction::class)->execute($tabulator, new DiscardReopenData($official, 1, 'Not a reopen at all.')), VersionConflictException::class);

    expect(Problems::current($approved))->toBe(['version_number' => 1, 'state' => 'approved']);
});

it('shows the second member that the revision was already handled', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    [$official] = verificationOfficialFinal($event);
    $revision = verificationReopenAction()->execute($tabulator, new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));
    resolve(DiscardReopenAction::class)->execute($tabulator, new DiscardReopenData($revision->id, 2, 'The reopen was a mistake.'));

    $exception = Thrown::by(fn () => resolve(ApproveResultAction::class)->execute(Users::tabulator(), new ApproveResultData($revision->id, 2)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 2, 'state' => 'discarded']);
});

it('refuses every actor but a COA member to discard a reopen', function (string $name): void {
    $event = VerificationWorld::event();
    [$official] = verificationOfficialFinal($event);
    $revision = verificationReopenAction()->execute(Users::tabulator(), new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION));

    Thrown::by(fn () => resolve(DiscardReopenAction::class)->execute(Users::named($name), new DiscardReopenData($revision->id, 2, 'Trying to cancel it.')), ForbiddenException::class);

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
    expect(VerificationWorld::stateOf($revision->id))->toBe('reopened');
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);

it('audits an entry that COA disqualifies in the reopened copy', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    [$official] = verificationOfficialFinal($event);
    $entries = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, null),
        new ResultEntryData($ceat, EntryStatus::Disqualified, null, null),
        new ResultEntryData($ceas, EntryStatus::Competing, 2, null),
    ];

    $reopened = verificationReopenAction()->execute(Users::tabulator(), new ReopenResultData($official, 1, VERIFICATION_REOPEN_JUSTIFICATION, $entries));

    $statuses = [];

    foreach ($reopened->entries as $entry) {
        $statuses[$entry->eventEntryId] = $entry->status;
    }

    expect($statuses[$ceat])->toBe(EntryStatus::Disqualified);
    expect(AuditRows::all('entry.disqualified'))->toHaveCount(1);
    expect(AuditRows::all('entry.disqualified')[0]['subject_id'])->toBe($reopened->id);
});
