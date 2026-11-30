<?php

declare(strict_types=1);

use App\Features\Submissions\Contracts\ReleasableResults;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\PublishResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\PublishResultData;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Exceptions\NotFoundException;
use App\Features\Verification\Exceptions\ScopeMismatchException;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\EventFixture;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\Thrown;

function verificationPublishAction(): PublishResultAction
{
    return resolve(PublishResultAction::class);
}

/**
 * @return array{0: int, 1: EventFixture}
 */
function verificationWithheldFinal(): array
{
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $versionId);
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($versionId, 1, publish: false));
    AuditRows::ignoreEverythingSoFar();

    return [$versionId, $event];
}

it('schedules a withheld final ranking for the next release run and audits it', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    [$versionId, $event] = verificationWithheldFinal();
    VerificationWorld::freezeClock('2026-12-14 07:30:00');

    $published = verificationPublishAction()->execute(Users::tabulator(), new PublishResultData($versionId, 1));

    expect($published->releaseAt?->toIso8601String())->toBe('2026-12-14T07:30:00+00:00');
    expect($published->publishedAt)->toBeNull();
    expect($published->state)->toBe(VersionState::Approved);
    expect(resolve(ReleasableResults::class)->dueVersionIds($event->editionId, CarbonImmutable::parse('2026-12-14 07:30:00', 'UTC')))->toBe([$versionId]);

    $audit = AuditRows::all();

    expect(array_column($audit, 'action'))->toBe(['result.release_scheduled']);
    expect($audit[0]['before'])->toHaveKey('release_at', null);
    expect($audit[0]['after'])->toHaveKey('release_at', '2026-12-14T07:30:00+00:00');
});

it('schedules a withheld result that the event lock already locked', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, VersionState::Locked);
    DB::table('result_versions')->where('id', $versionId)->update(['release_at' => null]);

    $published = verificationPublishAction()->execute(Users::tabulator(), new PublishResultData($versionId, 1));

    expect($published->releaseAt)->not->toBeNull();
});

it('refuses a second publish, so the release time never moves twice', function (): void {
    [$versionId] = verificationWithheldFinal();
    $first = verificationPublishAction()->execute(Users::tabulator(), new PublishResultData($versionId, 1));

    Thrown::by(fn (): ResultVersionData => verificationPublishAction()->execute(Users::tabulator(), new PublishResultData($versionId, 1)), VersionConflictException::class);

    expect(VerificationWorld::versionData($versionId)->releaseAt?->toIso8601String())->toBe($first->releaseAt?->toIso8601String());
    expect(AuditRows::all('result.release_scheduled'))->toHaveCount(1);
});

it('refuses a result that is scheduled, published or not approved', function (VersionState $state, bool $published): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, $state, publishedAt: $published ? CarbonImmutable::now() : null);

    Thrown::by(fn (): ResultVersionData => verificationPublishAction()->execute(Users::tabulator(), new PublishResultData($versionId, 1)), VersionConflictException::class);

    expect(AuditRows::all('result.release_scheduled'))->toBe([]);
})->with([
    'scheduled' => [VersionState::Approved, false],
    'published' => [VersionState::Approved, true],
    'submitted' => [VersionState::Submitted, false],
    'under review' => [VersionState::UnderReview, false],
    'rejected' => [VersionState::Rejected, false],
    'superseded' => [VersionState::Superseded, false],
]);

it('refuses a stale version number', function (): void {
    [$versionId] = verificationWithheldFinal();

    Thrown::by(fn (): ResultVersionData => verificationPublishAction()->execute(Users::tabulator(), new PublishResultData($versionId, 2)), VersionConflictException::class);

    expect(VerificationWorld::versionData($versionId)->releaseAt)->toBeNull();
});

it('refuses a round result, which is never public', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, VersionState::Approved, roundId: VerificationWorld::round($event->eventId));
    DB::table('result_versions')->where('id', $versionId)->update(['release_at' => null]);

    Thrown::by(fn (): ResultVersionData => verificationPublishAction()->execute(Users::tabulator(), new PublishResultData($versionId, 1)), ScopeMismatchException::class);

    expect(VerificationWorld::versionData($versionId)->releaseAt)->toBeNull();
});

it('answers not found for a missing result', function (): void {
    $exception = Thrown::by(fn (): ResultVersionData => verificationPublishAction()->execute(Users::tabulator(), new PublishResultData(999999, 1)), NotFoundException::class);

    expect($exception->problemType()->status())->toBe(404);
});

it('refuses every actor but a tabulator and writes a denied attempt', function (string $name): void {
    [$versionId] = verificationWithheldFinal();

    Thrown::by(fn (): ResultVersionData => verificationPublishAction()->execute(Users::named($name), new PublishResultData($versionId, 1)), ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['reason'])->toBe('verification.approve');
    expect(VerificationWorld::versionData($versionId)->releaseAt)->toBeNull();
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);

it('refuses to publish the result of an event that never releases publicly', function (): void {
    [$versionId, $event] = verificationWithheldFinal();
    DB::table('events')->where('id', $event->eventId)->update(['releases_results' => false]);

    $exception = Thrown::by(
        fn (): ResultVersionData => verificationPublishAction()->execute(Users::tabulator(), new PublishResultData($versionId, 1)),
        ScopeMismatchException::class,
    );

    expect($exception->problemDetail())->toBe('This event never releases its result to the public page.')
        ->and(DB::table('result_versions')->where('id', $versionId)->value('release_at'))->toBeNull();
});
