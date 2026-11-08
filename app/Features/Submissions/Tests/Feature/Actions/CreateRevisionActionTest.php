<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Actions\CreateRevisionAction;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\RevisionData;
use App\Features\Submissions\Enums\RevisionKind;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\EventFixture;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\Problems;
use App\Features\Submissions\Tests\Support\ResultInputs;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;
use Tests\Support\Thrown;

/**
 * @return array{0: EventFixture, 1: ResultVersion}
 */
function revisionWorld(VersionState $state = VersionState::UnderReview): array
{
    SubmissionsWorld::freezeClock('2026-12-14 06:30:00');
    $event = SubmissionsWorld::event(entries: 3);
    $version = ResultVersionFactory::new()
        ->forEvent($event->eventId)
        ->numbered(1)
        ->state(['state' => $state, 'remarks' => 'Sheet photo pending', 'photos_expected' => 2])
        ->submittedAt(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'))
        ->withRankedEntries(...$event->entryIds)
        ->createOne();

    return [$event, $version];
}

/**
 * @param  array<int, ResultEntryData>  $entries
 */
function reviseAsCorrection(int $versionId, array $entries, ?CarbonImmutable $releaseAt = null, int $expected = 1, ?string $remarks = null): RevisionData
{
    return new RevisionData($versionId, $expected, RevisionKind::Corrected, $entries, $remarks, $releaseAt ?? CarbonImmutable::parse('2026-12-14T16:30:00+08:00'));
}

/**
 * @param  array<int, ResultEntryData>  $entries
 */
function reviseAsReopen(int $versionId, array $entries = [], int $expected = 1): RevisionData
{
    return new RevisionData($versionId, $expected, RevisionKind::Reopened, $entries, null);
}

it('stores a correction as a new approved version and supersedes the one under review', function (): void {
    [$event, $source] = revisionWorld();
    $tabulator = SubmissionsWorld::user(Role::Tabulator);
    [$first, $second, $third] = $event->entryIds;

    $result = app(CreateRevisionAction::class)->execute($tabulator, reviseAsCorrection($source->id, ResultInputs::ranked([$second, $first, $third])));

    expect($result->versionNumber)->toBe(2)
        ->and($result->state)->toBe(VersionState::Approved)
        ->and($result->corrected)->toBeTrue()
        ->and($result->createdBy)->toBe($tabulator->id)
        ->and($result->clientUuid)->toBeNull()
        ->and($result->reopenedFromId)->toBeNull()
        ->and($result->photosExpected)->toBe(0)
        ->and($result->remarks)->toBe('Sheet photo pending')
        ->and($result->entries[0]->eventEntryId)->toBe($second);
    expect($result->approvedAt?->toIso8601String())->toBe('2026-12-14T06:30:00+00:00');
    expect($result->releaseAt?->toIso8601String())->toBe('2026-12-14T08:30:00+00:00');
    expect($result->submittedAt?->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');

    expect(ResultVersion::query()->findOrFail($source->id)->state)->toBe(VersionState::Superseded);
    expect(ResultEntry::query()->where('result_version_id', $source->id)->orderBy('id')->pluck('event_entry_id')->all())->toBe([$first, $second, $third]);
});

it('audits a correction with the entries before and after and the supersession', function (): void {
    [$event, $source] = revisionWorld();
    $tabulator = SubmissionsWorld::user(Role::Tabulator);
    [$first, $second, $third] = $event->entryIds;

    $result = app(CreateRevisionAction::class)->execute($tabulator, reviseAsCorrection($source->id, ResultInputs::ranked([$second, $first, $third])));

    $corrected = AuditRows::all('result.corrected');
    $superseded = AuditRows::all('result.superseded');

    expect($corrected)->toHaveCount(1)
        ->and($corrected[0]['actor_id'])->toBe($tabulator->id)
        ->and($corrected[0]['subject_id'])->toBe($result->id)
        ->and($corrected[0]['edition_id'])->toBe($event->editionId);
    expect($corrected[0]['before']['state'] ?? null)->toBe('under_review');
    expect(AuditRows::entries($corrected[0]['before'])[0]['event_entry_id'] ?? null)->toBe($first);
    expect(AuditRows::entries($corrected[0]['after'])[0]['event_entry_id'] ?? null)->toBe($second);
    expect($corrected[0]['after']['corrected'] ?? null)->toBeTrue();
    expect($superseded)->toHaveCount(1);
    expect($superseded[0]['subject_id'])->toBe($source->id);
});

it('writes the reason of a correction into the correction row and the supersession row', function (): void {
    [$event, $source] = revisionWorld();
    $reason = 'Second and third place were swapped on the sheet';
    [$first, $second, $third] = $event->entryIds;
    $input = new RevisionData($source->id, 1, RevisionKind::Corrected, ResultInputs::ranked([$first, $third, $second]), null, CarbonImmutable::parse('2026-12-14T16:30:00+08:00'), $reason);

    $result = app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), $input);

    $corrected = AuditRows::all('result.corrected');
    $superseded = AuditRows::all('result.superseded');

    expect($corrected)->toHaveCount(1)
        ->and($corrected[0]['subject_id'])->toBe($result->id)
        ->and($corrected[0]['reason'])->toBe($reason)
        ->and($superseded)->toHaveCount(1)
        ->and($superseded[0]['subject_id'])->toBe($source->id)
        ->and($superseded[0]['reason'])->toBe($reason);
    expect(ResultVersion::query()->findOrFail($result->id)->remarks)->toBe('Sheet photo pending');
});

it('writes the reason of a reopen into its audit row', function (VersionState $state): void {
    [, $source] = revisionWorld($state);
    $reason = 'The referee reported a wrong rank';

    $result = app(CreateRevisionAction::class)->execute(
        SubmissionsWorld::user(Role::Tabulator),
        new RevisionData($source->id, 1, RevisionKind::Reopened, [], null, null, $reason),
    );

    $audit = AuditRows::all('result.reopened');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_id'])->toBe($result->id)
        ->and($audit[0]['reason'])->toBe($reason);
    expect(AuditRows::all('result.superseded'))->toBe([]);
    expect(ResultVersion::query()->findOrFail($result->id)->remarks)->toBe('Sheet photo pending');
})->with([
    'approved' => VersionState::Approved,
    'locked' => VersionState::Locked,
]);

it('writes no reason into the audit rows of a revision when none is given', function (): void {
    [$event, $under] = revisionWorld();
    $action = app(CreateRevisionAction::class);
    $tabulator = SubmissionsWorld::user(Role::Tabulator);

    $action->execute($tabulator, reviseAsCorrection($under->id, ResultInputs::ranked(array_reverse($event->entryIds))));

    expect(AuditRows::all('result.corrected')[0]['reason'])->toBeNull();
    expect(AuditRows::all('result.superseded')[0]['reason'])->toBeNull();

    [, $approved] = revisionWorld(VersionState::Approved);

    $action->execute($tabulator, reviseAsReopen($approved->id));

    expect(AuditRows::all('result.reopened')[0]['reason'])->toBeNull();
});

it('lets the system correct as well', function (): void {
    [$event, $source] = revisionWorld();

    $result = app(CreateRevisionAction::class)->execute(ActorData::system(), reviseAsCorrection($source->id, ResultInputs::ranked($event->entryIds)));

    expect($result->createdBy)->toBeNull();
});

it('refuses a correction without the data the new approved version needs', function (string $case, string $field): void {
    [$event, $source] = revisionWorld();
    $entries = $case === 'no entries' ? [] : ResultInputs::ranked($event->entryIds);
    $input = new RevisionData($source->id, 1, RevisionKind::Corrected, $entries, null, $case === 'no release time' ? null : CarbonImmutable::parse('2026-12-14 08:30:00', 'UTC'));

    $exception = Thrown::by(fn () => app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), $input), InvalidResultException::class);

    expect(array_keys(Problems::errors($exception)))->toBe([$field]);
    expect(ResultVersion::query()->count())->toBe(1);
})->with([
    'no release time' => ['no release time', 'release_at'],
    'no entries' => ['no entries', 'entries'],
]);

it('validates the corrected entries like a submission', function (): void {
    [$event, $source] = revisionWorld();
    [$first, $second] = $event->entryIds;

    $exception = Thrown::by(
        fn () => app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), reviseAsCorrection($source->id, [
            new ResultEntryData($first, EntryStatus::Competing, 1, null),
            new ResultEntryData($second, EntryStatus::Competing, 3, null),
            new ResultEntryData($event->entryIds[2], EntryStatus::Disqualified, null, null),
        ])),
        InvalidResultException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['entries.1.rank']);
    expect(ResultVersion::query()->findOrFail($source->id)->state)->toBe(VersionState::UnderReview);
});

it('accepts a disqualification inside a correction', function (): void {
    [$event, $source] = revisionWorld();
    [$first, $second, $third] = $event->entryIds;

    $result = app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), reviseAsCorrection($source->id, [
        new ResultEntryData($first, EntryStatus::Competing, 1, null),
        new ResultEntryData($second, EntryStatus::Competing, 2, null),
        new ResultEntryData($third, EntryStatus::Disqualified, null, null),
    ]));

    expect($result->entries[2]->status)->toBe(EntryStatus::Disqualified)
        ->and($result->entries[2]->rank)->toBeNull();
});

it('refuses a correction of a version that is not under review', function (VersionState $state): void {
    [$event, $source] = revisionWorld($state);

    $exception = Thrown::by(
        fn () => app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), reviseAsCorrection($source->id, ResultInputs::ranked($event->entryIds))),
        VersionConflictException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => $state->value]);
    expect(ResultVersion::query()->count())->toBe(1);
})->with([
    'submitted' => VersionState::Submitted,
    'approved' => VersionState::Approved,
    'locked' => VersionState::Locked,
    'rejected' => VersionState::Rejected,
    'reopened' => VersionState::Reopened,
    'superseded' => VersionState::Superseded,
]);

it('answers 409 with the newest version when the expected number is stale', function (): void {
    [$event, $source] = revisionWorld();

    $exception = Thrown::by(
        fn () => app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), reviseAsCorrection($source->id, ResultInputs::ranked($event->entryIds), expected: 4)),
        VersionConflictException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'under_review']);
});

it('refuses every actor except COA and the system and audits the attempt', function (Role $role): void {
    [$event, $source] = revisionWorld();
    $actor = SubmissionsWorld::user($role);

    Thrown::by(fn () => app(CreateRevisionAction::class)->execute($actor, reviseAsCorrection($source->id, ResultInputs::ranked($event->entryIds))), ForbiddenException::class);
    Thrown::by(fn () => app(CreateRevisionAction::class)->execute($actor, reviseAsReopen($source->id)), ForbiddenException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(2)
        ->and($audit[0]['reason'])->toBe('submissions.revise');
    expect(ResultVersion::query()->count())->toBe(1);
})->with([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer]);

it('answers 404 for a source version that does not exist', function (): void {
    $exception = Thrown::by(fn () => app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), reviseAsReopen(999999)), NotFoundException::class);

    expect($exception->problemType()->status())->toBe(404);
});

it('reopens an approved or locked version as a new reopened copy and keeps the source official', function (VersionState $state): void {
    [$event, $source] = revisionWorld($state);
    $tabulator = SubmissionsWorld::user(Role::Tabulator);

    $result = app(CreateRevisionAction::class)->execute($tabulator, reviseAsReopen($source->id));

    expect($result->versionNumber)->toBe(2)
        ->and($result->state)->toBe(VersionState::Reopened)
        ->and($result->reopenedFromId)->toBe($source->id)
        ->and($result->corrected)->toBeFalse()
        ->and($result->createdBy)->toBe($tabulator->id)
        ->and($result->clientUuid)->toBeNull()
        ->and($result->remarks)->toBe('Sheet photo pending')
        ->and(array_map(fn (ResultEntryData $entry): int => $entry->eventEntryId, $result->entries))->toBe($event->entryIds);
    expect($result->approvedAt)->toBeNull();
    expect($result->releaseAt)->toBeNull();

    expect(ResultVersion::query()->findOrFail($source->id)->state)->toBe($state);

    $audit = AuditRows::all('result.reopened');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_id'])->toBe($result->id);
    expect($audit[0]['before']['state'] ?? null)->toBe($state->value);
    expect(AuditRows::all('result.superseded'))->toBe([]);
})->with([
    'approved' => VersionState::Approved,
    'locked' => VersionState::Locked,
]);

it('lets COA edit the entries of the reopened copy at once', function (): void {
    [$event, $source] = revisionWorld(VersionState::Approved);

    $result = app(CreateRevisionAction::class)->execute(
        SubmissionsWorld::user(Role::Tabulator),
        reviseAsReopen($source->id, ResultInputs::ranked(array_reverse($event->entryIds))),
    );

    expect($result->entries[0]->eventEntryId)->toBe($event->entryIds[2]);
});

it('refuses a second reopen while a reopened copy exists', function (): void {
    [, $source] = revisionWorld(VersionState::Approved);
    $action = app(CreateRevisionAction::class);
    $tabulator = SubmissionsWorld::user(Role::Tabulator);

    $action->execute($tabulator, reviseAsReopen($source->id));

    $exception = Thrown::by(fn () => $action->execute($tabulator, reviseAsReopen($source->id)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 2, 'state' => 'reopened']);
    expect(ResultVersion::query()->count())->toBe(2);
});

it('refuses to reopen a version that is not approved or locked', function (VersionState $state): void {
    [, $source] = revisionWorld($state);

    Thrown::by(fn () => app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), reviseAsReopen($source->id)), VersionConflictException::class);

    expect(ResultVersion::query()->count())->toBe(1);
})->with([
    'submitted' => VersionState::Submitted,
    'under review' => VersionState::UnderReview,
    'rejected' => VersionState::Rejected,
    'reopened' => VersionState::Reopened,
    'superseded' => VersionState::Superseded,
    'discarded' => VersionState::Discarded,
]);

it('rolls the correction back when the audit row cannot be written', function (): void {
    [$event, $source] = revisionWorld();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(CreateRevisionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), reviseAsCorrection($source->id, ResultInputs::ranked($event->entryIds))))
        ->toThrow(RuntimeException::class);

    expect(ResultVersion::query()->findOrFail($source->id)->state)->toBe(VersionState::UnderReview)
        ->and(ResultVersion::query()->count())->toBe(1)
        ->and(ResultEntry::query()->count())->toBe(3);
});
