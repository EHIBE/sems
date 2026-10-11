<?php

declare(strict_types=1);

use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\LifecycleStage;
use App\Features\Verification\Support\LifecycleStageResolver;
use Carbon\CarbonImmutable;

function verificationNow(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC');
}

function verificationEventData(bool $locked = false): EventData
{
    return new EventData(
        id: 1,
        editionId: 1,
        categoryId: 1,
        categoryName: 'Sports',
        name: 'Basketball',
        scoringFormat: ScoringFormat::RankPoints,
        isScored: true,
        isJudged: false,
        tiePolicy: TiePolicy::Average,
        forfeitPolicy: ForfeitPolicy::CloseGap,
        roundRule: RoundRule::None,
        releaseDelayOverride: null,
        officialVersionId: null,
        lockedAt: $locked ? verificationNow() : null,
    );
}

function verificationVersionData(VersionState $state, ?CarbonImmutable $publishedAt = null): ResultVersionData
{
    return new ResultVersionData(
        id: 10,
        eventId: 1,
        roundId: null,
        versionNumber: 1,
        state: $state,
        corrected: false,
        clientUuid: null,
        createdBy: 5,
        remarks: null,
        clientCreatedAt: null,
        photosExpected: 0,
        photosReceived: 0,
        reopenedFromId: null,
        submittedAt: verificationNow(),
        approvedAt: null,
        releaseAt: null,
        publishedAt: $publishedAt,
        lockedAt: null,
        entries: [],
    );
}

function verificationSession(string $startsAt, ?string $endsAt): SessionData
{
    return new SessionData(
        id: 1,
        eventId: 1,
        venueId: null,
        venueName: null,
        startsAt: CarbonImmutable::parse($startsAt, 'UTC'),
        endsAt: $endsAt === null ? null : CarbonImmutable::parse($endsAt, 'UTC'),
        label: null,
        dayNumber: null,
    );
}

it('stays scheduled without sessions, before a session and while a session runs', function (): void {
    $before = [verificationSession('2026-12-14 09:00:00', '2026-12-14 11:00:00')];
    $running = [verificationSession('2026-12-14 07:00:00', '2026-12-14 09:00:00')];

    expect(LifecycleStageResolver::resolve(verificationEventData(), null, null, [], verificationNow()))->toBe(LifecycleStage::Scheduled);
    expect(LifecycleStageResolver::resolve(verificationEventData(), null, null, $before, verificationNow()))->toBe(LifecycleStage::Scheduled);
    expect(LifecycleStageResolver::resolve(verificationEventData(), null, null, $running, verificationNow()))->toBe(LifecycleStage::Scheduled);
});

it('waits for a result when every session is over or, without an end time, has started', function (): void {
    $sessions = [verificationSession('2026-12-14 02:00:00', '2026-12-14 04:00:00'), verificationSession('2026-12-14 06:00:00', null)];

    expect(LifecycleStageResolver::resolve(verificationEventData(), null, null, $sessions, verificationNow()))->toBe(LifecycleStage::AwaitingResult);
});

it('is still scheduled while one of two sessions has not started', function (): void {
    $sessions = [verificationSession('2026-12-14 02:00:00', '2026-12-14 04:00:00'), verificationSession('2026-12-14 09:00:00', null)];

    expect(LifecycleStageResolver::resolve(verificationEventData(), null, null, $sessions, verificationNow()))->toBe(LifecycleStage::Scheduled);
});

it('is awaiting the result the moment the last session ends', function (): void {
    $sessions = [verificationSession('2026-12-14 06:00:00', '2026-12-14 08:00:00')];

    expect(LifecycleStageResolver::resolve(verificationEventData(), null, null, $sessions, verificationNow()))->toBe(LifecycleStage::AwaitingResult);
});

it('follows the newest result while it waits for COA', function (VersionState $state, LifecycleStage $stage): void {
    expect(LifecycleStageResolver::resolve(verificationEventData(), verificationVersionData($state), null, [], verificationNow()))->toBe($stage);
})->with([
    'submitted' => [VersionState::Submitted, LifecycleStage::Submitted],
    'under review' => [VersionState::UnderReview, LifecycleStage::UnderReview],
    'reopened shows as under review' => [VersionState::Reopened, LifecycleStage::UnderReview],
]);

it('shows a rejected result as awaiting the next try', function (): void {
    $sessions = [verificationSession('2026-12-14 02:00:00', '2026-12-14 04:00:00')];

    expect(LifecycleStageResolver::resolve(verificationEventData(), verificationVersionData(VersionState::Rejected), null, $sessions, verificationNow()))->toBe(LifecycleStage::AwaitingResult);
});

it('follows the official result once nothing newer waits', function (VersionState $state, ?CarbonImmutable $publishedAt, LifecycleStage $stage): void {
    $official = verificationVersionData($state, $publishedAt);

    expect(LifecycleStageResolver::resolve(verificationEventData(), $official, $official, [], verificationNow()))->toBe($stage);
})->with([
    'approved' => [VersionState::Approved, null, LifecycleStage::Approved],
    'published' => [VersionState::Approved, CarbonImmutable::parse('2026-12-14 07:00:00', 'UTC'), LifecycleStage::Published],
    'locked' => [VersionState::Locked, null, LifecycleStage::Locked],
]);

it('keeps the official stage when the newest version is a discarded reopen', function (): void {
    $official = verificationVersionData(VersionState::Approved);

    expect(LifecycleStageResolver::resolve(verificationEventData(), verificationVersionData(VersionState::Discarded), $official, [], verificationNow()))->toBe(LifecycleStage::Approved);
});

it('reads a locked event as locked even when only its flag says so', function (): void {
    expect(LifecycleStageResolver::resolve(verificationEventData(locked: true), null, null, [], verificationNow()))->toBe(LifecycleStage::Locked);
    expect(LifecycleStageResolver::resolve(verificationEventData(locked: true), null, verificationVersionData(VersionState::Approved), [], verificationNow()))->toBe(LifecycleStage::Locked);
});

it('lets a pending result win over the locked flag so a reopen shows under review', function (): void {
    expect(LifecycleStageResolver::resolve(verificationEventData(locked: true), verificationVersionData(VersionState::Reopened), verificationVersionData(VersionState::Locked), [], verificationNow()))->toBe(LifecycleStage::UnderReview);
});

it('says which stages can be locked and reopened', function (): void {
    expect(array_map(static fn (LifecycleStage $stage): bool => $stage->canLock(), LifecycleStage::cases()))->toBe([false, false, false, false, true, true, false]);
    expect(array_map(static fn (LifecycleStage $stage): bool => $stage->canReopen(), LifecycleStage::cases()))->toBe([false, false, false, false, true, true, true]);
    expect(array_map(static fn (LifecycleStage $stage): string => $stage->label(), LifecycleStage::cases()))
        ->toBe(['Scheduled', 'Awaiting result', 'Submitted', 'Under review', 'Approved', 'Published', 'Locked']);
});
