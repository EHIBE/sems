<?php

declare(strict_types=1);

use App\Features\Events\Contracts\EventAvailability;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\IdempotencyKeyReusedException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\FakeEventAvailability;
use App\Features\Submissions\Tests\Support\Problems;
use App\Features\Submissions\Tests\Support\ResultInputs;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\Event;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

const SUBMIT_UUID = '0f8fad5b-d9cb-469f-a165-70867728950e';

it('records a submitted final ranking for the assigned volunteer', function (): void {
    Event::fake([ResultSubmitted::class]);
    SubmissionsWorld::freezeClock('2026-12-14 06:02:11');
    $event = SubmissionsWorld::event(entries: 3);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $input = ResultInputs::newResult($event->eventId, ResultInputs::scored($event->entryIds), clientUuid: SUBMIT_UUID, remarks: 'Match ended on time', photosExpected: 2);

    $result = app(SubmitResultAction::class)->execute($volunteer, $input);

    expect($result->versionNumber)->toBe(1)
        ->and($result->state)->toBe(VersionState::Submitted)
        ->and($result->roundId)->toBeNull()
        ->and($result->corrected)->toBeFalse()
        ->and($result->createdBy)->toBe($volunteer->id)
        ->and($result->clientUuid)->toBe(SUBMIT_UUID)
        ->and($result->remarks)->toBe('Match ended on time')
        ->and($result->photosExpected)->toBe(2)
        ->and($result->photosReceived)->toBe(0)
        ->and($result->photosPending())->toBeTrue()
        ->and($result->entries)->toHaveCount(3);
    expect($result->submittedAt?->toIso8601String())->toBe('2026-12-14T06:02:11+00:00');
    expect($result->approvedAt)->toBeNull();
    expect($result->releaseAt)->toBeNull();

    expect($result->entries[0]->eventEntryId)->toBe($event->entryIds[0])
        ->and($result->entries[0]->rank)->toBe(1)
        ->and($result->entries[0]->rawScoreThousandths)->toBe(78000)
        ->and($result->entries[1]->rawScoreThousandths)->toBe(76500);

    Event::assertDispatched(ResultSubmitted::class, fn (ResultSubmitted $dispatched): bool => $dispatched->versionId === $result->id
        && $dispatched->eventId === $event->eventId
        && $dispatched->editionId === $event->editionId
        && $dispatched->roundId === null
        && $dispatched->versionNumber === 1
        && $dispatched->submittedByUserId === $volunteer->id
        && $dispatched->supersededVersionId === null);
});

it('audits the submission with the entries in the same transaction', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $result = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds)));

    $audit = AuditRows::all('result.submitted');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_type'])->toBe('user')
        ->and($audit[0]['actor_id'])->toBe($volunteer->id)
        ->and($audit[0]['subject_type'])->toBe('result_version')
        ->and($audit[0]['subject_id'])->toBe($result->id)
        ->and($audit[0]['edition_id'])->toBe($event->editionId);
    expect($audit[0]['after']['state'] ?? null)->toBe('submitted');
    expect($audit[0]['after']['version_number'] ?? null)->toBe(1);
    expect(AuditRows::entries($audit[0]['after']))->toHaveCount(2);
    expect(AuditRows::entries($audit[0]['after'])[0]['rank'] ?? null)->toBe(1);
});

it('accepts a result for an informational round of the event', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $roundId = SubmissionsWorld::round($event->eventId);
    SubmissionsWorld::assign($event->eventId, (int) $volunteer->id, roundId: $roundId);

    $result = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), roundId: $roundId));

    expect($result->roundId)->toBe($roundId)
        ->and($result->isFinalRanking())->toBeFalse();
});

it('keeps a round and the final ranking apart so both can be submitted', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $roundId = SubmissionsWorld::round($event->eventId);
    SubmissionsWorld::assign($event->eventId, (int) $volunteer->id, roundId: $roundId);
    $action = app(SubmitResultAction::class);

    $round = $action->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), roundId: $roundId));
    $final = $action->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds)));

    expect($round->versionNumber)->toBe(1)
        ->and($final->versionNumber)->toBe(1)
        ->and($round->id)->not->toBe($final->id);
});

it('stores a tie by sharing the rank and a forfeit without a rank', function (): void {
    $event = SubmissionsWorld::event(entries: 4);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    [$first, $second, $third, $fourth] = $event->entryIds;

    $result = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, [
        new ResultEntryData($first, EntryStatus::Competing, 1, null),
        new ResultEntryData($second, EntryStatus::Competing, 2, null),
        new ResultEntryData($third, EntryStatus::Competing, 2, null),
        new ResultEntryData($fourth, EntryStatus::Forfeit, null, null),
    ]));

    expect(array_map(fn (ResultEntryData $entry): ?int => $entry->rank, $result->entries))->toBe([1, 2, 2, null])
        ->and($result->entries[3]->status)->toBe(EntryStatus::Forfeit);
});

it('numbers the next version after the highest one of the scope, rejected and superseded included', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->rejected()->createOne();

    $result = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds)));

    expect($result->versionNumber)->toBe(3);
});

it('refuses a second result while the scope is in review or official', function (VersionState $state): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->state(['state' => $state])->createOne();

    $exception = Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        VersionConflictException::class,
    );

    expect($exception->problemType()->status())->toBe(409);
    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => $state->value]);
    expect(ResultVersion::query()->count())->toBe(1);
})->with([
    'submitted' => VersionState::Submitted,
    'under review' => VersionState::UnderReview,
    'approved' => VersionState::Approved,
    'locked' => VersionState::Locked,
    'reopened' => VersionState::Reopened,
]);

it('lets a volunteer submit a new version after a rejection', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->rejected()->createOne();

    $result = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds)));

    expect($result->versionNumber)->toBe(2)
        ->and($result->state)->toBe(VersionState::Submitted);
});

it('refuses a result that another assigned volunteer already submitted', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId, primary: true);
    $dan = SubmissionsWorld::volunteer($event->eventId);
    $action = app(SubmitResultAction::class);

    $action->execute($vic, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds)));

    $exception = Thrown::by(
        fn () => $action->execute($dan, ResultInputs::newResult($event->eventId, ResultInputs::ranked(array_reverse($event->entryIds)))),
        VersionConflictException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'submitted']);
});

it('converts a lost version number race into a conflict', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->rejected()->createOne();

    ResultVersion::creating(static function (ResultVersion $version): void {
        $version->version_number = 1;
    });

    try {
        $exception = Thrown::by(
            fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
            VersionConflictException::class,
        );
    } finally {
        app('events')->forget('eloquent.creating: '.ResultVersion::class);
    }

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'rejected']);
    expect(ResultEntry::query()->count())->toBe(0);
});

it('returns the stored version when the same client uuid is sent again with the same content', function (): void {
    Event::fake([ResultSubmitted::class]);
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $input = ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), clientUuid: SUBMIT_UUID, remarks: 'Done');
    $action = app(SubmitResultAction::class);

    $first = $action->execute($volunteer, $input);
    $second = $action->execute($volunteer, $input);

    expect($second->id)->toBe($first->id)
        ->and(ResultVersion::query()->count())->toBe(1)
        ->and(AuditRows::all('result.submitted'))->toHaveCount(1);
    Event::assertDispatchedTimes(ResultSubmitted::class, 1);
});

it('refuses a client uuid that was used for different content', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $action = app(SubmitResultAction::class);

    $action->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), clientUuid: SUBMIT_UUID));

    $exception = Thrown::by(
        fn () => $action->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked(array_reverse($event->entryIds)), clientUuid: SUBMIT_UUID)),
        IdempotencyKeyReusedException::class,
    );

    expect($exception->problemType()->status())->toBe(422);
    expect(ResultVersion::query()->count())->toBe(1);
});

it('refuses a client uuid that belongs to another volunteer', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $vic = SubmissionsWorld::volunteer($event->eventId);
    $dan = SubmissionsWorld::volunteer($event->eventId);
    $input = ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), clientUuid: SUBMIT_UUID);
    $action = app(SubmitResultAction::class);

    $action->execute($vic, $input);

    $exception = Thrown::by(fn () => $action->execute($dan, $input), IdempotencyKeyReusedException::class);

    expect($exception->problemType()->status())->toBe(422);
    expect(ResultVersion::query()->count())->toBe(1);
});

it('refuses every role except an assigned volunteer and audits the denied attempt', function (Role $role): void {
    $event = SubmissionsWorld::event(entries: 2);
    $actor = SubmissionsWorld::user($role);

    Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($actor, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        ForbiddenException::class,
    );

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($actor->id)
        ->and($audit[0]['reason'])->toBe('submissions.submit');
    expect(ResultVersion::query()->count())->toBe(0);
})->with([Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication]);

it('refuses a judge actor', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $judge = new ActorData(ActorKind::Judge, 9, null, 'Judge');

    Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($judge, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        ForbiddenException::class,
    );

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
});

it('answers 404 and audits when the volunteer is not assigned to the event', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $stranger = SubmissionsWorld::volunteer();

    Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($stranger, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        NotFoundException::class,
    );

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.not_assigned')
        ->and($audit[0]['subject_type'])->toBe('event')
        ->and($audit[0]['subject_id'])->toBe($event->eventId);
    expect(ResultVersion::query()->count())->toBe(0);
});

it('answers 404 for an event that does not exist', function (): void {
    $volunteer = SubmissionsWorld::volunteer();

    $exception = Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult(987654, ResultInputs::ranked([1, 2]))),
        NotFoundException::class,
    );

    expect($exception->problemType()->status())->toBe(404);
    expect(AuditRows::all())->toBe([]);
});

it('refuses a result for an event that takes no scores', function (): void {
    $event = SubmissionsWorld::event(entries: 2, scored: false);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $exception = Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        InvalidResultException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['event_id']);
});

it('refuses a result for a locked event with a conflict', function (): void {
    $event = SubmissionsWorld::event(entries: 2, locked: true);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $exception = Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        VersionConflictException::class,
    );

    expect($exception->problemType()->status())->toBe(409);
});

it('refuses a result when the edition of the event is closed', function (string $actorKind): void {
    $event = SubmissionsWorld::event(entries: 2);
    $actor = $actorKind === 'system' ? ActorData::system() : SubmissionsWorld::volunteer($event->eventId);
    $availability = new FakeEventAvailability(false);
    app()->instance(EventAvailability::class, $availability);
    $auditBefore = count(AuditRows::all());

    $exception = Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($actor, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        VersionConflictException::class,
    );

    expect($exception->problemType()->status())->toBe(409)
        ->and($exception->problemDetail())->toBe('This edition is closed.')
        ->and($exception->problemExtensions())->toBe(['retryable' => false])
        ->and($availability->asked)->toBe([$event->eventId]);
    expect(ResultVersion::query()->count())->toBe(0);
    expect(ResultEntry::query()->count())->toBe(0);
    expect(count(AuditRows::all()))->toBe($auditBefore);
})->with(['volunteer', 'system']);

it('takes a result while the edition of the event accepts results', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $availability = new FakeEventAvailability(true);
    app()->instance(EventAvailability::class, $availability);

    $result = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds)));

    expect($result->state)->toBe(VersionState::Submitted)
        ->and($availability->asked)->toBe([$event->eventId]);
});

it('asks the real availability and refuses an event of a closed edition but takes one of an active edition', function (): void {
    $closed = SubmissionsWorld::event(EditionFactory::new()->real()->closed()->createOne()->id, entries: 2);
    $open = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($closed->eventId);
    SubmissionsWorld::assign($open->eventId, (int) $volunteer->id);
    $action = app(SubmitResultAction::class);

    $exception = Thrown::by(
        fn () => $action->execute($volunteer, ResultInputs::newResult($closed->eventId, ResultInputs::ranked($closed->entryIds))),
        VersionConflictException::class,
    );

    expect($exception->problemDetail())->toBe('This edition is closed.');
    expect($action->execute($volunteer, ResultInputs::newResult($open->eventId, ResultInputs::ranked($open->entryIds)))->eventId)->toBe($open->eventId);
    expect(ResultVersion::query()->count())->toBe(1);
});

it('tells an unassigned volunteer nothing about a closed edition', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $stranger = SubmissionsWorld::volunteer();
    $availability = new FakeEventAvailability(false);
    app()->instance(EventAvailability::class, $availability);

    Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($stranger, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        NotFoundException::class,
    );

    expect($availability->asked)->toBe([]);
});

it('leaves the results of a judged event to the judging tabulation', function (): void {
    $event = SubmissionsWorld::event(entries: 2, judged: true);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        ForbiddenException::class,
    );

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.judged_results_are_automatic');
    expect(ResultVersion::query()->count())->toBe(0);
});

it('leaves a judged round to the judging tabulation but lets a volunteer submit an informational round of a judged event', function (): void {
    $event = SubmissionsWorld::event(entries: 2, judged: true);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $judgedRound = SubmissionsWorld::round($event->eventId, judged: true, sequence: 1);
    $plainRound = SubmissionsWorld::round($event->eventId, sequence: 2);
    SubmissionsWorld::assign($event->eventId, (int) $volunteer->id, roundId: $plainRound);
    $action = app(SubmitResultAction::class);

    Thrown::by(
        fn () => $action->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), roundId: $judgedRound)),
        ForbiddenException::class,
    );

    $result = $action->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), roundId: $plainRound));

    expect($result->roundId)->toBe($plainRound);
});

it('lets the system submit the tabulated result of a judged event without a user', function (): void {
    Event::fake([ResultSubmitted::class]);
    $event = SubmissionsWorld::event(entries: 2, judged: true);

    $result = app(SubmitResultAction::class)->execute(ActorData::system(), ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds)));

    expect($result->createdBy)->toBeNull()
        ->and($result->clientUuid)->toBeNull()
        ->and($result->state)->toBe(VersionState::Submitted);

    $audit = AuditRows::all('result.submitted');

    expect($audit[0]['actor_type'])->toBe('system')
        ->and($audit[0]['actor_id'])->toBeNull();
    Event::assertDispatched(ResultSubmitted::class, fn (ResultSubmitted $dispatched): bool => $dispatched->submittedByUserId === null);
});

it('refuses a round that belongs to another event or does not exist', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $foreignRound = SubmissionsWorld::round($other->eventId);

    foreach ([$foreignRound, 999999] as $roundId) {
        $exception = Thrown::by(
            fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), roundId: $roundId)),
            InvalidResultException::class,
        );

        expect(array_keys(Problems::errors($exception)))->toBe(['round_id']);
    }
});

it('rejects an invalid entry list with the field errors keyed by position', function (string $case, string $field): void {
    $event = SubmissionsWorld::event(entries: 3);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    [$first, $second, $third] = $event->entryIds;
    $other = SubmissionsWorld::event(entries: 1);

    $entries = match ($case) {
        'missing entry' => [new ResultEntryData($first, EntryStatus::Competing, 1, null), new ResultEntryData($second, EntryStatus::Competing, 2, null)],
        'foreign entry' => [new ResultEntryData($first, EntryStatus::Competing, 1, null), new ResultEntryData($second, EntryStatus::Competing, 2, null), new ResultEntryData($other->entryIds[0], EntryStatus::Competing, 3, null)],
        'duplicate entry' => [new ResultEntryData($first, EntryStatus::Competing, 1, null), new ResultEntryData($first, EntryStatus::Competing, 2, null), new ResultEntryData($second, EntryStatus::Competing, 3, null)],
        'gap in ranks' => [new ResultEntryData($first, EntryStatus::Competing, 1, null), new ResultEntryData($second, EntryStatus::Competing, 2, null), new ResultEntryData($third, EntryStatus::Competing, 4, null)],
        'competing without rank' => [new ResultEntryData($first, EntryStatus::Competing, 1, null), new ResultEntryData($second, EntryStatus::Competing, null, null), new ResultEntryData($third, EntryStatus::Competing, 2, null)],
        'forfeit with rank' => [new ResultEntryData($first, EntryStatus::Competing, 1, null), new ResultEntryData($second, EntryStatus::Competing, 2, null), new ResultEntryData($third, EntryStatus::Forfeit, 3, null)],
        'negative score' => [new ResultEntryData($first, EntryStatus::Competing, 1, -1), new ResultEntryData($second, EntryStatus::Competing, 2, null), new ResultEntryData($third, EntryStatus::Competing, 3, null)],
        'score above the column' => [new ResultEntryData($first, EntryStatus::Competing, 1, 100000000), new ResultEntryData($second, EntryStatus::Competing, 2, null), new ResultEntryData($third, EntryStatus::Competing, 3, null)],
        'rank skipped after a forfeit under close gap' => [new ResultEntryData($first, EntryStatus::Competing, 1, null), new ResultEntryData($second, EntryStatus::Competing, 3, null), new ResultEntryData($third, EntryStatus::Forfeit, null, null)],
        default => [],
    };

    $exception = Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, $entries)),
        InvalidResultException::class,
    );

    expect($exception->problemType()->status())->toBe(422);
    expect(array_keys(Problems::errors($exception)))->toContain($field);
    expect(ResultVersion::query()->count())->toBe(0);
})->with([
    'missing entry' => ['missing entry', 'entries'],
    'foreign entry' => ['foreign entry', 'entries.2.event_entry_id'],
    'duplicate entry' => ['duplicate entry', 'entries.1.event_entry_id'],
    'gap in ranks' => ['gap in ranks', 'entries.2.rank'],
    'competing without rank' => ['competing without rank', 'entries.1.rank'],
    'forfeit with rank' => ['forfeit with rank', 'entries.2.rank'],
    'negative score' => ['negative score', 'entries.0.raw_score'],
    'score above the column' => ['score above the column', 'entries.0.raw_score'],
    'rank skipped after a forfeit under close gap' => ['rank skipped after a forfeit under close gap', 'entries.1.rank'],
    'empty list' => ['empty list', 'entries'],
]);

it('rejects too long remarks and a wrong number of expected photos', function (?string $remarks, int $photos, string $field): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $exception = Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), remarks: $remarks, photosExpected: $photos)),
        InvalidResultException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe([$field]);
})->with([
    'remarks above 2000 characters' => [str_repeat('a', 2001), 0, 'remarks'],
    'four photos' => [null, 4, 'photos_expected'],
    'negative photos' => [null, -1, 'photos_expected'],
]);

it('accepts remarks of exactly 2000 characters and three expected photos', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $result = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), remarks: str_repeat('a', 2000), photosExpected: 3));

    expect($result->photosExpected)->toBe(3)
        ->and(mb_strlen((string) $result->remarks))->toBe(2000);
});

it('supersedes the unreviewed version of the same scope when the system re-tabulates', function (VersionState $state): void {
    Event::fake([ResultSubmitted::class]);
    $event = SubmissionsWorld::event(entries: 2, judged: true);
    $old = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->bySystem()->state(['state' => $state])->createOne();

    $result = app(SubmitResultAction::class)->execute(ActorData::system(), ResultInputs::newResult($event->eventId, ResultInputs::ranked(array_reverse($event->entryIds))));

    expect($result->versionNumber)->toBe(2)
        ->and($result->state)->toBe(VersionState::Submitted)
        ->and(ResultVersion::query()->findOrFail($old->id)->state)->toBe(VersionState::Superseded);

    $superseded = AuditRows::all('result.superseded');

    expect($superseded)->toHaveCount(1)
        ->and($superseded[0]['subject_id'])->toBe($old->id)
        ->and(CanonicalJson::of($superseded[0]['before']))->toBe(CanonicalJson::of(['version_number' => 1, 'state' => $state->value]))
        ->and(CanonicalJson::of($superseded[0]['after']))->toBe(CanonicalJson::of(['version_number' => 1, 'state' => 'superseded', 'superseded_by_version_number' => 2]));
    Event::assertDispatched(ResultSubmitted::class, fn (ResultSubmitted $dispatched): bool => $dispatched->supersededVersionId === $old->id && $dispatched->versionNumber === 2);
})->with([
    'submitted' => VersionState::Submitted,
    'under review' => VersionState::UnderReview,
]);

it('does not let the system replace an official or reopened version', function (VersionState $state): void {
    $event = SubmissionsWorld::event(entries: 2, judged: true);
    $old = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->bySystem()->state(['state' => $state])->createOne();

    Thrown::by(
        fn () => app(SubmitResultAction::class)->execute(ActorData::system(), ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        VersionConflictException::class,
    );

    expect(ResultVersion::query()->findOrFail($old->id)->state)->toBe($state);
    expect(ResultVersion::query()->count())->toBe(1);
})->with([
    'approved' => VersionState::Approved,
    'locked' => VersionState::Locked,
    'reopened' => VersionState::Reopened,
]);

it('never lets a volunteer replace a submitted version', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $old = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->byUser($volunteer->id ?? 0)->submitted()->createOne();

    Thrown::by(
        fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))),
        VersionConflictException::class,
    );

    expect(ResultVersion::query()->findOrFail($old->id)->state)->toBe(VersionState::Submitted);
});

it('rolls everything back and dispatches nothing when the audit row cannot be written', function (): void {
    Event::fake([ResultSubmitted::class]);
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds))))
        ->toThrow(RuntimeException::class);

    expect(ResultVersion::query()->count())->toBe(0)
        ->and(ResultEntry::query()->count())->toBe(0);
    Event::assertNotDispatched(ResultSubmitted::class);
});

it('stores the device time of the submission only for display', function (): void {
    SubmissionsWorld::freezeClock('2026-12-14 06:00:00');
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);

    $result = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult(
        $event->eventId,
        ResultInputs::ranked($event->entryIds),
        clientCreatedAt: CarbonImmutable::parse('2026-12-14T13:59:00+08:00'),
    ));

    expect($result->clientCreatedAt?->utc()->toIso8601String())->toBe('2026-12-14T05:59:00+00:00');
    expect($result->submittedAt?->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
});
