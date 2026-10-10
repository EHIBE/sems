<?php

declare(strict_types=1);

use App\Features\Editions\Actions\CloseEditionAction;
use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\ResultsWaitingForReleaseException;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Models\Queries\UnpublishedApprovedResults;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Illuminate\Support\Facades\DB;
use Tests\Support\Thrown;

function unpublishedResults(int $editionId): int
{
    return resolve(EditionCloseGuard::class)->unpublishedResults($editionId);
}

it('is the implementation Verification binds for the edition close guard', function (): void {
    expect(resolve(EditionCloseGuard::class))->toBeInstanceOf(UnpublishedApprovedResults::class);
});

it('counts nothing for an edition without events', function (): void {
    expect(unpublishedResults(VerificationWorld::activeEdition()))->toBe(0);
});

it('counts every event whose official final ranking is not published', function (VersionState $state, int $expected): void {
    $event = VerificationWorld::event();
    $other = VerificationWorld::event(VerificationWorld::activeEdition());
    VerificationWorld::version($event, $state);
    VerificationWorld::version($other, VersionState::Approved, publishedAt: CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'));

    expect(unpublishedResults($event->editionId))->toBe($expected);
})->with([
    'approved' => [VersionState::Approved, 1],
    'locked' => [VersionState::Locked, 1],
    'submitted' => [VersionState::Submitted, 0],
    'under review' => [VersionState::UnderReview, 0],
    'rejected' => [VersionState::Rejected, 0],
    'superseded' => [VersionState::Superseded, 0],
]);

it('does not count a final ranking that was published', function (): void {
    $event = VerificationWorld::event();
    VerificationWorld::version($event, VersionState::Approved, publishedAt: CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'));

    expect(unpublishedResults($event->editionId))->toBe(0);
});

it('counts an approved correction that no release published even when its original was', function (): void {
    $event = VerificationWorld::event();
    VerificationWorld::version($event, VersionState::Superseded, publishedAt: CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'));
    VerificationWorld::version($event, VersionState::Approved, number: 2);

    expect(unpublishedResults($event->editionId))->toBe(1);
});

it('does not count the approved result of a round because only final rankings are published', function (): void {
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    VerificationWorld::version($event, VersionState::Approved, roundId: $roundId);

    expect(unpublishedResults($event->editionId))->toBe(0);
});

it('counts only the events of the edition it is asked for', function (): void {
    $first = VerificationWorld::event();
    $second = VerificationWorld::event(EditionFactory::new()->real()->closed()->createOne()->id);
    VerificationWorld::version($first, VersionState::Approved);
    VerificationWorld::version($second, VersionState::Approved);

    expect(unpublishedResults($first->editionId))->toBe(1)
        ->and(unpublishedResults($second->editionId))->toBe(1);
});

it('keeps a real edition open while an approved result waits for release and closes it once it is published', function (): void {
    VerificationWorld::freezeClock('2026-12-14 07:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, VersionState::Approved);
    $actor = Users::actor(Role::SsgOfficer);

    $exception = Thrown::by(
        fn () => resolve(CloseEditionAction::class)->execute($actor, $event->editionId),
        ResultsWaitingForReleaseException::class,
    );

    expect($exception->problemDetail())->toBe('1 approved result is waiting for release, close the edition after it is published.');
    expect(DB::table('editions')->where('id', $event->editionId)->value('status'))->toBe(EditionStatus::Active->value);

    VerificationWorld::publish($versionId, CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'));

    $closed = resolve(CloseEditionAction::class)->execute($actor, $event->editionId);

    expect($closed->status)->toBe(EditionStatus::Closed);
});

it('closes a rehearsal edition with approved results that never publish', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->active()->createOne();
    $event = VerificationWorld::event($rehearsal->id);
    VerificationWorld::version($event, VersionState::Approved);

    $closed = resolve(CloseEditionAction::class)->execute(Users::actor(Role::SsgOfficer), $rehearsal->id);

    expect($closed->status)->toBe(EditionStatus::Closed);
});
