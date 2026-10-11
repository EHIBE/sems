<?php

declare(strict_types=1);

use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventAvailability;
use App\Features\Submissions\Actions\EditResultAction;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\IdempotencyKeyReusedException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\EventFixture;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\FakeEventAvailability;
use App\Features\Submissions\Tests\Support\FixedSettings;
use App\Features\Submissions\Tests\Support\FrozenClock;
use App\Features\Submissions\Tests\Support\Problems;
use App\Features\Submissions\Tests\Support\ResultInputs;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingsReader;
use Database\Factories\AttachmentFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

const EDIT_UUID = '6c84fb90-12c4-41d4-a8e5-1f0b8b3a9a11';

/**
 * @return array{0: EventFixture, 1: ActorData, 2: ResultVersionData, 3: FrozenClock}
 */
function editWorld(): array
{
    $clock = SubmissionsWorld::freezeClock('2026-12-14 06:00:00');
    $event = SubmissionsWorld::event(entries: 3);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $version = app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds), remarks: 'First try', photosExpected: 1));

    return [$event, $volunteer, $version, $clock];
}

it('replaces the submitted version with a new one inside the edit window', function (): void {
    [$event, $volunteer, $first, $clock] = editWorld();
    $clock->advance('+4 minutes');
    Event::fake([ResultSubmitted::class]);
    $swapped = array_reverse($event->entryIds);

    $second = app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, ResultInputs::ranked($swapped), remarks: 'Corrected order', photosExpected: 0));

    expect($second->versionNumber)->toBe(2)
        ->and($second->state)->toBe(VersionState::Submitted)
        ->and($second->createdBy)->toBe($volunteer->id)
        ->and($second->roundId)->toBeNull()
        ->and($second->remarks)->toBe('Corrected order')
        ->and($second->entries[0]->eventEntryId)->toBe($swapped[0]);
    expect($second->submittedAt?->toIso8601String())->toBe('2026-12-14T06:04:00+00:00');

    $old = ResultVersion::query()->findOrFail($first->id);

    expect($old->state)->toBe(VersionState::Superseded)
        ->and($old->remarks)->toBe('First try');

    Event::assertDispatched(ResultSubmitted::class, fn (ResultSubmitted $dispatched): bool => $dispatched->versionId === $second->id
        && $dispatched->supersededVersionId === $first->id
        && $dispatched->versionNumber === 2
        && $dispatched->submittedByUserId === $volunteer->id);
});

it('audits the supersession of the old version and the submission of the new one', function (): void {
    [, $volunteer, $first] = editWorld();
    $before = count(AuditRows::all());

    $second = app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries));

    $audit = array_slice(AuditRows::all(), $before);

    expect(array_map(fn (array $row): string => $row['action'], $audit))->toBe(['result.superseded', 'result.submitted']);
    expect($audit[0]['subject_id'])->toBe($first->id);
    expect(CanonicalJson::of($audit[0]['before']))->toBe(CanonicalJson::of(['version_number' => 1, 'state' => 'submitted']));
    expect(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['version_number' => 1, 'state' => 'superseded', 'superseded_by_version_number' => 2]));
    expect($audit[1]['subject_id'])->toBe($second->id);
    expect($audit[1]['actor_id'])->toBe($volunteer->id);
});

it('leaves the photos on the version they were uploaded to', function (): void {
    [, $volunteer, $first] = editWorld();
    AttachmentFactory::new()->forVersion($first->id)->createOne();

    $second = app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries));

    expect(Attachment::query()->where('result_version_id', $first->id)->count())->toBe(1)
        ->and(Attachment::query()->where('result_version_id', $second->id)->count())->toBe(0)
        ->and($second->photosReceived)->toBe(0);
});

it('accepts an edit at the last second of the window and refuses it one second later', function (): void {
    [, $volunteer, $first, $clock] = editWorld();
    $action = app(EditResultAction::class);
    $clock->advance('+10 minutes +1 second');

    $exception = Thrown::by(fn () => $action->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries)), ForbiddenException::class);

    expect($exception->getMessage())->toBe('edit-window-closed')
        ->and($exception->problemType()->status())->toBe(403);

    $clock->advance('-1 second');

    expect($action->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries))->versionNumber)->toBe(2);
});

it('reads the edit window from the settings', function (): void {
    [, $volunteer, $first, $clock] = editWorld();
    app()->instance(SettingsReader::class, new FixedSettings(2));
    $clock->advance('+3 minutes');

    Thrown::by(fn () => app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries)), ForbiddenException::class);
    expect(ResultVersion::query()->count())->toBe(1);
});

it('answers 409 with the current version when the expected number is stale', function (): void {
    [, $volunteer, $first] = editWorld();
    $action = app(EditResultAction::class);
    $action->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries));

    $exception = Thrown::by(fn () => $action->execute($volunteer, ResultInputs::edit($first->id, 7, $first->entries)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 2, 'state' => 'submitted']);
});

it('answers 409 when the old version was already replaced', function (): void {
    [, $volunteer, $first] = editWorld();
    $action = app(EditResultAction::class);
    $action->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries));

    $exception = Thrown::by(fn () => $action->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 2, 'state' => 'submitted']);
    expect(ResultVersion::query()->count())->toBe(2);
});

it('answers 409 once COA has taken the version in review or decided on it', function (VersionState $state): void {
    [, $volunteer, $first] = editWorld();
    ResultVersion::query()->whereKey($first->id)->update(['state' => $state->value]);

    $exception = Thrown::by(fn () => app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => $state->value]);
    expect(ResultVersion::query()->count())->toBe(1);
})->with([
    'under review' => VersionState::UnderReview,
    'approved' => VersionState::Approved,
    'locked' => VersionState::Locked,
    'rejected' => VersionState::Rejected,
]);

it('answers 404 and audits when another volunteer tries to edit the version', function (): void {
    [$event, , $first] = editWorld();
    $other = SubmissionsWorld::volunteer($event->eventId);

    Thrown::by(fn () => app(EditResultAction::class)->execute($other, ResultInputs::edit($first->id, 1, $first->entries)), NotFoundException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($other->id)
        ->and($audit[0]['reason'])->toBe('submissions.not_owner')
        ->and($audit[0]['subject_id'])->toBe($first->id);
    expect(ResultVersion::query()->findOrFail($first->id)->state)->toBe(VersionState::Submitted);
});

it('answers 404 for a version that does not exist and for a system version', function (): void {
    [$event, $volunteer] = editWorld();
    $systemVersion = ResultVersion::factory()->forEvent($event->eventId)->numbered(5)->bySystem()->createOne();
    $action = app(EditResultAction::class);

    Thrown::by(fn () => $action->execute($volunteer, ResultInputs::edit(999999, 1, [])), NotFoundException::class);
    Thrown::by(fn () => $action->execute($volunteer, ResultInputs::edit($systemVersion->id, 5, [])), NotFoundException::class);

    expect(AuditRows::all('auth.denied'))->toHaveCount(2);
});

it('answers 404 when the volunteer is no longer assigned to the event', function (): void {
    [$event, $volunteer, $first] = editWorld();
    DB::table('volunteer_assignments')->where('event_id', $event->eventId)->where('user_id', $volunteer->id)->delete();

    Thrown::by(fn () => app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries)), NotFoundException::class);

    expect(ResultVersion::query()->count())->toBe(1);
});

it('refuses the staff roles and audits the denied attempt', function (Role $role): void {
    [, , $first] = editWorld();
    $actor = SubmissionsWorld::user($role);

    Thrown::by(fn () => app(EditResultAction::class)->execute($actor, ResultInputs::edit($first->id, 1, $first->entries)), ForbiddenException::class);

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.edit');
})->with([Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff]);

it('answers 409 when the event was locked meanwhile', function (): void {
    [$event, $volunteer, $first] = editWorld();
    DB::table('events')->where('id', $event->eventId)->update(['locked_at' => '2026-12-14 06:01:00']);

    $exception = Thrown::by(fn () => app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries)), VersionConflictException::class);

    expect($exception->problemType()->status())->toBe(409);
    expect(ResultVersion::query()->count())->toBe(1);
});

it('refuses an edit when the edition was closed after the submission', function (): void {
    [$event, $volunteer, $first] = editWorld();
    $availability = new FakeEventAvailability(false);
    app()->instance(EventAvailability::class, $availability);
    $auditBefore = count(AuditRows::all());

    $exception = Thrown::by(fn () => app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries)), VersionConflictException::class);

    expect($exception->problemType()->status())->toBe(409)
        ->and($exception->problemDetail())->toBe('This edition is closed.')
        ->and($exception->problemExtensions())->toBe(['retryable' => false])
        ->and($availability->asked)->toBe([$event->eventId]);
    expect(ResultVersion::query()->count())->toBe(1);
    expect(ResultVersion::query()->findOrFail($first->id)->state)->toBe(VersionState::Submitted);
    expect(count(AuditRows::all()))->toBe($auditBefore);
});

it('edits while the edition of the event accepts results', function (): void {
    [$event, $volunteer, $first] = editWorld();
    $availability = new FakeEventAvailability(true);
    app()->instance(EventAvailability::class, $availability);

    $second = app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries));

    expect($second->versionNumber)->toBe(2)
        ->and($availability->asked)->toBe([$event->eventId]);
});

it('asks the real availability and refuses an edit once the edition row is closed', function (): void {
    [$event, $volunteer, $first] = editWorld();
    $action = app(EditResultAction::class);

    DB::table('editions')->where('id', $event->editionId)->update(['status' => EditionStatus::Closed->value]);

    $exception = Thrown::by(fn () => $action->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries)), VersionConflictException::class);

    expect($exception->problemDetail())->toBe('This edition is closed.');
    expect(ResultVersion::query()->count())->toBe(1);

    DB::table('editions')->where('id', $event->editionId)->update(['status' => EditionStatus::Active->value]);

    expect($action->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries))->versionNumber)->toBe(2);
});

it('rejects invalid content and keeps the old version untouched', function (): void {
    [$event, $volunteer, $first] = editWorld();

    $exception = Thrown::by(
        fn () => app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, ResultInputs::ranked(array_slice($event->entryIds, 0, 2)))),
        InvalidResultException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['entries']);
    expect(ResultVersion::query()->findOrFail($first->id)->state)->toBe(VersionState::Submitted)
        ->and(ResultVersion::query()->count())->toBe(1);
});

it('returns the existing version when the same client uuid is edited again with the same content', function (): void {
    [$event, $volunteer, $first] = editWorld();
    $swapped = ResultInputs::ranked(array_reverse($event->entryIds));
    $action = app(EditResultAction::class);

    $second = $action->execute($volunteer, ResultInputs::edit($first->id, 1, $swapped, clientUuid: EDIT_UUID));
    $again = $action->execute($volunteer, ResultInputs::edit($first->id, 1, $swapped, clientUuid: EDIT_UUID));

    expect($again->id)->toBe($second->id)
        ->and(ResultVersion::query()->count())->toBe(2);
});

it('refuses a client uuid reused for different content', function (): void {
    [$event, $volunteer, $first] = editWorld();
    $action = app(EditResultAction::class);

    $action->execute($volunteer, ResultInputs::edit($first->id, 1, ResultInputs::ranked(array_reverse($event->entryIds)), clientUuid: EDIT_UUID));

    $exception = Thrown::by(
        fn () => $action->execute($volunteer, ResultInputs::edit($first->id, 1, ResultInputs::ranked($event->entryIds), clientUuid: EDIT_UUID)),
        IdempotencyKeyReusedException::class,
    );

    expect($exception->problemType()->status())->toBe(422);
});

it('rolls the supersession back when the audit row cannot be written', function (): void {
    [, $volunteer, $first] = editWorld();
    Event::fake([ResultSubmitted::class]);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(EditResultAction::class)->execute($volunteer, ResultInputs::edit($first->id, 1, $first->entries)))->toThrow(RuntimeException::class);

    expect(ResultVersion::query()->findOrFail($first->id)->state)->toBe(VersionState::Submitted)
        ->and(ResultVersion::query()->count())->toBe(1);
    Event::assertNotDispatched(ResultSubmitted::class);
});
