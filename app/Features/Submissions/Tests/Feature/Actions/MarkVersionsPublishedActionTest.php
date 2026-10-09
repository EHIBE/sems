<?php

declare(strict_types=1);

use App\Features\Submissions\Actions\MarkVersionsPublishedAction;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\FailingAuditRecorder;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;
use Tests\Support\Thrown;

beforeEach(function (): void {
    SubmissionsWorld::freezeClock('2026-12-14 08:10:00');
});

function publishedAtOf(int $versionId): ?string
{
    return ResultVersion::query()->findOrFail($versionId)->published_at?->toIso8601String();
}

it('marks the due official final rankings as published and audits each one', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $approved = ResultVersionFactory::new()->forEvent($event->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'))->createOne();
    $locked = ResultVersionFactory::new()->forEvent($other->eventId)->locked()->releasingAt(CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'))->createOne();

    $count = app(MarkVersionsPublishedAction::class)->execute(
        ActorData::system(),
        [$approved->id, $locked->id],
        CarbonImmutable::parse('2026-12-14 08:10:00', 'UTC'),
    );

    expect($count)->toBe(2);
    expect(publishedAtOf($approved->id))->toBe('2026-12-14T08:10:00+00:00');
    expect(publishedAtOf($locked->id))->toBe('2026-12-14T08:10:00+00:00');

    $audit = AuditRows::all('result.published');

    expect($audit)->toHaveCount(2)
        ->and($audit[0]['actor_type'])->toBe('system')
        ->and($audit[0]['subject_id'])->toBe($approved->id)
        ->and($audit[0]['edition_id'])->toBe($event->editionId)
        ->and($audit[1]['edition_id'])->toBe($other->editionId);
    $before = $audit[0]['before'] ?? [];

    expect($before)->toHaveKey('published_at');
    expect($before['published_at'])->toBeNull();
    expect($audit[0]['after']['published_at'] ?? null)->toBe('2026-12-14T08:10:00+00:00');
});

it('never publishes a version that is not yet due, is a round result or is not official', function (string $case): void {
    $event = SubmissionsWorld::event(entries: 2);
    $roundId = SubmissionsWorld::round($event->eventId);
    $due = CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC');

    $factory = ResultVersionFactory::new()->forEvent($event->eventId);
    $version = match ($case) {
        'release in the future' => $factory->approved(releaseAt: CarbonImmutable::parse('2026-12-14 08:10:01', 'UTC'))->createOne(),
        'round result' => $factory->forRound($roundId)->approved(releaseAt: $due)->createOne(),
        'submitted' => $factory->submitted()->releasingAt($due)->createOne(),
        'under review' => $factory->underReview()->releasingAt($due)->createOne(),
        'superseded' => $factory->superseded()->releasingAt($due)->createOne(),
        'reopened' => $factory->reopened()->releasingAt($due)->createOne(),
        default => $factory->rejected()->releasingAt($due)->createOne(),
    };

    $count = app(MarkVersionsPublishedAction::class)->execute(ActorData::system(), [$version->id], CarbonImmutable::parse('2026-12-14 08:10:00', 'UTC'));

    expect($count)->toBe(0);
    expect(publishedAtOf($version->id))->toBeNull();
    expect(AuditRows::all())->toBe([]);
})->with([
    'release in the future',
    'round result',
    'submitted',
    'under review',
    'superseded',
    'reopened',
    'rejected',
]);

it('sets the publication time once and never moves it', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 07:00:00', 'UTC'))->published(CarbonImmutable::parse('2026-12-14 07:05:00', 'UTC'))->createOne();

    $count = app(MarkVersionsPublishedAction::class)->execute(ActorData::system(), [$version->id], CarbonImmutable::parse('2026-12-14 08:10:00', 'UTC'));

    expect($count)->toBe(0);
    expect(publishedAtOf($version->id))->toBe('2026-12-14T07:05:00+00:00');
});

it('stores a publication time given in another timezone as UTC', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'))->createOne();

    app(MarkVersionsPublishedAction::class)->execute(ActorData::system(), [$version->id], CarbonImmutable::parse('2026-12-14T16:09:00+08:00'));

    expect(publishedAtOf($version->id))->toBe('2026-12-14T08:09:00+00:00');
});

it('refuses a publication time that has not come yet', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'))->createOne();

    $exception = Thrown::by(
        fn () => app(MarkVersionsPublishedAction::class)->execute(ActorData::system(), [$version->id], CarbonImmutable::parse('2026-12-14 08:10:01', 'UTC')),
        InvalidResultException::class,
    );

    expect($exception->problemType()->status())->toBe(422);
    expect(publishedAtOf($version->id))->toBeNull();
});

it('does nothing for an empty list', function (): void {
    expect(app(MarkVersionsPublishedAction::class)->execute(ActorData::system(), [], CarbonImmutable::parse('2026-12-14 08:10:00', 'UTC')))->toBe(0);
});

it('lets only the system mark versions as published and audits the denied attempts', function (Role $role): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'))->createOne();
    $actor = SubmissionsWorld::user($role);

    Thrown::by(
        fn () => app(MarkVersionsPublishedAction::class)->execute($actor, [$version->id], CarbonImmutable::parse('2026-12-14 08:10:00', 'UTC')),
        ForbiddenException::class,
    );

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.mark_published');
    expect(publishedAtOf($version->id))->toBeNull();
})->with([Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('rolls the publication back when an audit row cannot be written', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->approved(releaseAt: CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'))->createOne();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(MarkVersionsPublishedAction::class)->execute(ActorData::system(), [$version->id], CarbonImmutable::parse('2026-12-14 08:10:00', 'UTC')))
        ->toThrow(RuntimeException::class);

    expect(publishedAtOf($version->id))->toBeNull();
});
