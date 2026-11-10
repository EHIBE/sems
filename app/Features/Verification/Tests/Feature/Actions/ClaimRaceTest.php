<?php

declare(strict_types=1);

use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\CorrectResultAction;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\Actions\RejectResultAction;
use App\Features\Verification\Actions\ReleaseClaimAction;
use App\Features\Verification\Actions\WaivePhotosAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\CorrectResultData;
use App\Features\Verification\DTOs\OpenResultData;
use App\Features\Verification\DTOs\RejectResultData;
use App\Features\Verification\DTOs\ReleaseClaimData;
use App\Features\Verification\DTOs\WaivePhotosData;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Tests\Support\ClaimRace;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Authorization\ActorData;
use Tests\Support\Thrown;

const VERIFICATION_RACE_REASON = 'The sheet photo shows the second place finished first.';

/**
 * @return array{versionId: int, actor: ActorData, entries: list<int>, race: ClaimRace, rivalClaimEnds: string}
 */
function verificationRace(string $scenario): array
{
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $rival = Users::tabulator();
    $actor = Users::tabulator();
    $versionId = VerificationWorld::version($event, photosExpected: $scenario === 'waive' ? 2 : 0);
    $rivalClaimEnds = '2026-12-14T06:10:00+00:00';

    if ($scenario === 'approve' || $scenario === 'correct') {
        VerificationWorld::open(Users::tabulator(), $versionId);
        VerificationWorld::freezeClock('2026-12-14 06:30:00');
        $rivalClaimEnds = '2026-12-14T06:40:00+00:00';
    }

    $race = ClaimRace::arm(static fn (): ResultVersionData => VerificationWorld::open($rival, $versionId));

    return ['versionId' => $versionId, 'actor' => $actor, 'entries' => $event->entryIds, 'race' => $race, 'rivalClaimEnds' => $rivalClaimEnds];
}

it('honours a claim another member takes after the first read and before the lock', function (string $scenario): void {
    $world = verificationRace($scenario);
    $versionId = $world['versionId'];
    $actor = $world['actor'];
    [$first, $second, $third] = $world['entries'];

    $attempt = match ($scenario) {
        'approve' => static fn () => resolve(ApproveResultAction::class)->execute($actor, new ApproveResultData($versionId, 1)),
        'reject' => static fn () => resolve(RejectResultAction::class)->execute($actor, new RejectResultData($versionId, 1, 'The sheet is not legible.')),
        'correct' => static fn () => resolve(CorrectResultAction::class)->execute($actor, new CorrectResultData($versionId, 1, VerificationWorld::ranking($second, $first, $third), VERIFICATION_RACE_REASON)),
        default => static fn () => resolve(WaivePhotosAction::class)->execute($actor, new WaivePhotosData($versionId, 1, VERIFICATION_RACE_REASON)),
    };

    $exception = Thrown::by($attempt, ClaimHeldException::class);

    expect($world['race']->fired())->toBeTrue();
    expect($exception->problemExtensions()['claim_expires_at'] ?? null)->toBe($world['rivalClaimEnds']);
    expect($exception->problemType()->status())->toBe(409);
})->with(['approve', 'reject', 'correct', 'waive']);

it('refuses to open a result whose expired claim the rival took over at the same moment', function (): void {
    $world = verificationRace('approve');

    $exception = Thrown::by(
        static fn () => resolve(OpenResultAction::class)->execute($world['actor'], new OpenResultData($world['versionId'], 1)),
        ClaimHeldException::class,
    );

    expect($world['race']->fired())->toBeTrue();
    expect($exception->problemExtensions()['claim_expires_at'] ?? null)->toBe($world['rivalClaimEnds']);
});

it('does not let a member release a claim the rival took at the same moment', function (): void {
    $world = verificationRace('approve');

    $exception = Thrown::by(
        static fn () => resolve(ReleaseClaimAction::class)->execute($world['actor'], new ReleaseClaimData($world['versionId'], 1)),
        ClaimHeldException::class,
    );

    expect($world['race']->fired())->toBeTrue();
    expect($exception->problemExtensions()['claim_expires_at'] ?? null)->toBe($world['rivalClaimEnds']);
});
