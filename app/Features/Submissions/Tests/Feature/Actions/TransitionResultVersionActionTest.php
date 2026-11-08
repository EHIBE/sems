<?php

declare(strict_types=1);

use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\Problems;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;
use Tests\Support\Thrown;

dataset('transitions from every state', function (): Generator {
    foreach (VersionTransition::cases() as $transition) {
        foreach (VersionState::cases() as $state) {
            yield "{$transition->value} from {$state->value}" => [$transition, $state, in_array($state, $transition->allowedFrom(), true)];
        }
    }
});

dataset('audited transitions', [
    'open' => [VersionTransition::Open, VersionState::Submitted, 'result.opened'],
    'release the claim' => [VersionTransition::Release, VersionState::UnderReview, 'result.claim_expired'],
    'approve' => [VersionTransition::Approve, VersionState::UnderReview, 'result.approved'],
    'reject' => [VersionTransition::Reject, VersionState::Submitted, 'result.rejected'],
    'lock' => [VersionTransition::Lock, VersionState::Approved, 'result.locked'],
    'approve the revision' => [VersionTransition::ApproveRevision, VersionState::Reopened, 'result.reopen_approved'],
    'discard the reopen' => [VersionTransition::Discard, VersionState::Reopened, 'result.reopen_discarded'],
    'supersede' => [VersionTransition::Supersede, VersionState::Approved, 'result.superseded'],
]);

function transitionInput(int $versionId, VersionTransition $transition, int $expected = 1, ?string $reason = null): TransitionData
{
    $needsRelease = $transition === VersionTransition::Approve || $transition === VersionTransition::ApproveRevision;

    return new TransitionData($versionId, $expected, $transition, $needsRelease ? CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC') : null, $reason);
}

it('moves a version along the state machine only from the states the transition allows', function (VersionTransition $transition, VersionState $from, bool $allowed): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $from])->createOne();
    $tabulator = SubmissionsWorld::user(Role::Tabulator);
    $action = app(TransitionResultVersionAction::class);

    if ($allowed) {
        expect($action->execute($tabulator, transitionInput($version->id, $transition))->state)->toBe($transition->target());
        expect(ResultVersion::query()->findOrFail($version->id)->state)->toBe($transition->target());
        expect(AuditRows::all())->toHaveCount(1);

        return;
    }

    $exception = Thrown::by(fn () => $action->execute($tabulator, transitionInput($version->id, $transition)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => $from->value]);
    expect(ResultVersion::query()->findOrFail($version->id)->state)->toBe($from);
    expect(AuditRows::all())->toBe([]);
})->with('transitions from every state');

it('writes the audit action that names the transition', function (VersionTransition $transition, VersionState $from, string $action): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $from])->createOne();

    app(TransitionResultVersionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), transitionInput($version->id, $transition));

    $audit = AuditRows::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe($action)
        ->and($audit[0]['subject_type'])->toBe('result_version')
        ->and($audit[0]['subject_id'])->toBe($version->id)
        ->and($audit[0]['edition_id'])->toBe($event->editionId);
    expect($audit[0]['before']['state'] ?? null)->toBe($from->value);
    expect($audit[0]['after']['state'] ?? null)->toBe($transition->target()->value);
})->with('audited transitions');

it('writes the reason of the transition into its audit row', function (VersionTransition $transition, VersionState $from, string $action): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $from])->createOne();
    $reason = 'Scores do not add up with the sheet';

    app(TransitionResultVersionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), transitionInput($version->id, $transition, reason: $reason));

    $audit = AuditRows::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe($action)
        ->and($audit[0]['reason'])->toBe($reason);
})->with('audited transitions');

it('writes no reason into the audit row when none is given', function (VersionTransition $transition, VersionState $from, string $action): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $from])->createOne();

    app(TransitionResultVersionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), transitionInput($version->id, $transition));

    $audit = AuditRows::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe($action)
        ->and($audit[0]['reason'])->toBeNull();
})->with('audited transitions');

it('keeps the reason out of the stored version and out of the returned data', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->submitted()->withRemarks('Keep me')->createOne();

    $result = app(TransitionResultVersionAction::class)->execute(
        SubmissionsWorld::user(Role::Tabulator),
        transitionInput($version->id, VersionTransition::Reject, reason: 'Photo is blurred'),
    );

    expect($result->remarks)->toBe('Keep me')
        ->and(ResultVersion::query()->findOrFail($version->id)->remarks)->toBe('Keep me');
});

it('lets the system write the reason of a transition as well', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->underReview()->createOne();

    app(TransitionResultVersionAction::class)->execute(ActorData::system(), transitionInput($version->id, VersionTransition::Release, reason: 'Claim expired after 15 minutes'));

    $audit = AuditRows::all('result.claim_expired');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_type'])->toBe('system')
        ->and($audit[0]['reason'])->toBe('Claim expired after 15 minutes');
});

it('stamps the approval time and the release time and stores them in UTC', function (): void {
    SubmissionsWorld::freezeClock('2026-12-14 06:05:00');
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->underReview()->withRemarks('Keep me')->createOne();

    $result = app(TransitionResultVersionAction::class)->execute(
        SubmissionsWorld::user(Role::Tabulator),
        new TransitionData($version->id, 1, VersionTransition::Approve, CarbonImmutable::parse('2026-12-14T16:05:00+08:00')),
    );

    expect($result->approvedAt?->toIso8601String())->toBe('2026-12-14T06:05:00+00:00');
    expect($result->releaseAt?->toIso8601String())->toBe('2026-12-14T08:05:00+00:00');
    expect($result->publishedAt)->toBeNull();
    expect($result->lockedAt)->toBeNull();

    $stored = ResultVersion::query()->findOrFail($version->id);

    expect($stored->remarks)->toBe('Keep me')
        ->and($stored->version_number)->toBe(1);
});

it('stamps the lock time and nothing else on a lock', function (): void {
    SubmissionsWorld::freezeClock('2026-12-14 09:00:00');
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->approved()->createOne();

    $result = app(TransitionResultVersionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), transitionInput($version->id, VersionTransition::Lock));

    expect($result->lockedAt?->toIso8601String())->toBe('2026-12-14T09:00:00+00:00');
    expect($result->state)->toBe(VersionState::Locked);
    expect($result->publishedAt)->toBeNull();
});

it('requires a release time to approve', function (VersionTransition $transition, VersionState $from): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $from])->createOne();

    $exception = Thrown::by(
        fn () => app(TransitionResultVersionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), new TransitionData($version->id, 1, $transition)),
        InvalidResultException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['release_at']);
    expect(ResultVersion::query()->findOrFail($version->id)->state)->toBe($from);
})->with([
    'approve' => [VersionTransition::Approve, VersionState::UnderReview],
    'approve a revision' => [VersionTransition::ApproveRevision, VersionState::Reopened],
]);

it('answers 409 with the newest version of the scope when the expected number is stale', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->superseded()->createOne();
    $second = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(2)->submitted()->createOne();

    $exception = Thrown::by(
        fn () => app(TransitionResultVersionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), transitionInput($second->id, VersionTransition::Open, expected: 1)),
        VersionConflictException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 2, 'state' => 'submitted']);
});

it('lets the second of two COA members who act at once see the current state', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->submitted()->createOne();
    $action = app(TransitionResultVersionAction::class);
    $first = SubmissionsWorld::user(Role::Tabulator);
    $second = SubmissionsWorld::user(Role::Tabulator);

    $action->execute($first, transitionInput($version->id, VersionTransition::Open));

    $exception = Thrown::by(fn () => $action->execute($second, transitionInput($version->id, VersionTransition::Open)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'under_review']);
});

it('keeps the scopes of one event apart when it looks for the newest version', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    $final = ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->submitted()->createOne();
    ResultVersionFactory::new()->forEvent($event->eventId)->forRound($roundId)->numbered(4)->submitted()->createOne();

    $exception = Thrown::by(
        fn () => app(TransitionResultVersionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), transitionInput($final->id, VersionTransition::Open, expected: 3)),
        VersionConflictException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'submitted']);
});

it('lets a COA member and the system call it and refuses everyone else with an audit row', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->submitted()->createOne();
    $action = app(TransitionResultVersionAction::class);

    foreach ([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer] as $role) {
        $actor = $role === Role::Volunteer ? $volunteer : SubmissionsWorld::user($role);

        Thrown::by(fn () => $action->execute($actor, transitionInput($version->id, VersionTransition::Open)), ForbiddenException::class);
    }

    expect(AuditRows::all('auth.denied'))->toHaveCount(4);
    expect(ResultVersion::query()->findOrFail($version->id)->state)->toBe(VersionState::Submitted);

    $action->execute(ActorData::system(), transitionInput($version->id, VersionTransition::Open));

    expect(ResultVersion::query()->findOrFail($version->id)->state)->toBe(VersionState::UnderReview);
});

it('answers 404 for a version that does not exist', function (): void {
    $exception = Thrown::by(
        fn () => app(TransitionResultVersionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), transitionInput(999999, VersionTransition::Open)),
        NotFoundException::class,
    );

    expect($exception->problemType()->status())->toBe(404);
});

it('leaves the version untouched when the audit row cannot be written', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->submitted()->createOne();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(TransitionResultVersionAction::class)->execute(SubmissionsWorld::user(Role::Tabulator), transitionInput($version->id, VersionTransition::Open)))
        ->toThrow(RuntimeException::class);

    expect(ResultVersion::query()->findOrFail($version->id)->state)->toBe(VersionState::Submitted);
});
