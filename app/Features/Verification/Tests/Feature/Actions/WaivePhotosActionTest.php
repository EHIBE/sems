<?php

declare(strict_types=1);

use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\Actions\WaivePhotosAction;
use App\Features\Verification\DTOs\WaivePhotosData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\Problems;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use Tests\Support\Thrown;

const VERIFICATION_WAIVER_REASON = 'The photo of the score sheet was lost in the rain.';

function verificationWaiveAction(): WaivePhotosAction
{
    return resolve(WaivePhotosAction::class);
}

it('waives the missing photos with a reason, a decision and an audit row', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event, photosExpected: 2);
    VerificationWorld::open($tabulator, $versionId);

    $waived = verificationWaiveAction()->execute($tabulator, new WaivePhotosData($versionId, 1, VERIFICATION_WAIVER_REASON));

    expect($waived->state)->toBe(VersionState::UnderReview);

    $decision = Decision::query()->where('decision', VerificationDecision::PhotoWaived->value)->sole();

    expect($decision->result_version_id)->toBe($versionId);
    expect($decision->decided_by)->toBe($tabulator->id);
    expect($decision->reason)->toBe(VERIFICATION_WAIVER_REASON);
    expect($decision->from_state)->toBe(VersionState::UnderReview);
    expect($decision->to_state)->toBe(VersionState::UnderReview);

    $audit = AuditRows::all('result.photo_waived');

    expect($audit)->toHaveCount(1);
    expect($audit[0]['reason'])->toBe(VERIFICATION_WAIVER_REASON);
    expect($audit[0]['subject_id'])->toBe($versionId);
    expect($audit[0]['edition_id'])->toBe($event->editionId);
    expect($audit[0]['before'])->toBe(['photos_expected' => 2, 'photos_received' => 0]);
});

it('waives photos of a result that is still in the queue', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, photosExpected: 1);

    verificationWaiveAction()->execute(Users::tabulator(), new WaivePhotosData($versionId, 1, VERIFICATION_WAIVER_REASON));

    expect(Decision::query()->sole()->from_state)->toBe(VersionState::Submitted);
});

it('requires a reason', function (?string $reason): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, photosExpected: 1);

    $exception = Thrown::by(fn (): ResultVersionData => verificationWaiveAction()->execute(Users::tabulator(), new WaivePhotosData($versionId, 1, $reason)), InvalidDecisionException::class);

    expect(Problems::errors($exception))->toHaveKey('reason');
    expect(Decision::query()->count())->toBe(0);
})->with([
    'missing' => [null],
    'blank' => ['   '],
]);

it('has nothing to waive when every expected photo arrived or none was expected', function (int $expected, int $received): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, photosExpected: $expected);
    VerificationWorld::attach($versionId, $received);

    $exception = Thrown::by(fn (): ResultVersionData => verificationWaiveAction()->execute(Users::tabulator(), new WaivePhotosData($versionId, 1, VERIFICATION_WAIVER_REASON)), InvalidDecisionException::class);

    expect(Problems::errors($exception))->toHaveKey('photos');
    expect(Decision::query()->count())->toBe(0);
})->with([
    'none expected' => [0, 0],
    'all arrived' => [2, 2],
]);

it('waives the photos of a result only once', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event, photosExpected: 1);
    verificationWaiveAction()->execute($tabulator, new WaivePhotosData($versionId, 1, VERIFICATION_WAIVER_REASON));

    $exception = Thrown::by(fn (): ResultVersionData => verificationWaiveAction()->execute($tabulator, new WaivePhotosData($versionId, 1, VERIFICATION_WAIVER_REASON)), InvalidDecisionException::class);

    expect(Problems::errors($exception))->toHaveKey('photos');
    expect(Decision::query()->where('decision', VerificationDecision::PhotoWaived->value)->count())->toBe(1);
});

it('makes a member wait while another member holds the claim', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, photosExpected: 1);
    VerificationWorld::open(Users::tabulator(), $versionId);

    Thrown::by(fn (): ResultVersionData => verificationWaiveAction()->execute(Users::tabulator(), new WaivePhotosData($versionId, 1, VERIFICATION_WAIVER_REASON)), ClaimHeldException::class);

    expect(Decision::query()->where('decision', VerificationDecision::PhotoWaived->value)->count())->toBe(0);
});

it('refuses to waive photos of a result that is no longer waiting for review', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, VersionState::Approved, photosExpected: 1);

    $exception = Thrown::by(fn (): ResultVersionData => verificationWaiveAction()->execute(Users::tabulator(), new WaivePhotosData($versionId, 1, VERIFICATION_WAIVER_REASON)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'approved']);
});

it('refuses every actor but a COA member to waive photos', function (string $name): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, photosExpected: 1);

    Thrown::by(fn (): ResultVersionData => verificationWaiveAction()->execute(Users::named($name), new WaivePhotosData($versionId, 1, VERIFICATION_WAIVER_REASON)), ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['reason'])->toBe('verification.waive_photos');
    expect(Decision::query()->count())->toBe(0);
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);
