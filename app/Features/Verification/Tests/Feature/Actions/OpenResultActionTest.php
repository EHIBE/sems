<?php

declare(strict_types=1);

use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\DTOs\OpenResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultOpenedForReview;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Exceptions\NotFoundException;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\FailingAuditRecorder;
use App\Features\Verification\Tests\Support\FixedSettings;
use App\Features\Verification\Tests\Support\Problems;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingsReader;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

function verificationOpenAction(): OpenResultAction
{
    return resolve(OpenResultAction::class);
}

it('opens a submitted result, claims it for the member and records the decision', function (): void {
    Event::fake([ResultOpenedForReview::class]);
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $tabulator = Users::tabulator();

    $opened = verificationOpenAction()->execute($tabulator, new OpenResultData($versionId, 1));

    $claim = Claim::query()->where('result_version_id', $versionId)->sole();
    $decision = Decision::query()->sole();

    expect($opened->state)->toBe(VersionState::UnderReview);
    expect($claim->claimed_by)->toBe($tabulator->id);
    expect($claim->claimed_at->toIso8601String())->toBe($clock->now()->toIso8601String());
    expect($claim->expires_at->toIso8601String())->toBe('2026-12-14T06:10:00+00:00');
    expect($decision->decision)->toBe(VerificationDecision::Opened);
    expect($decision->decided_by)->toBe($tabulator->id);
    expect($decision->from_state)->toBe(VersionState::Submitted);
    expect($decision->to_state)->toBe(VersionState::UnderReview);
    expect($decision->result_version_id)->toBe($versionId);
    expect(AuditRows::actions())->toBe(['result.opened']);

    Event::assertDispatched(
        ResultOpenedForReview::class,
        static fn (ResultOpenedForReview $dispatched): bool => $dispatched->versionId === $versionId
            && $dispatched->claimedByUserId === $tabulator->id
            && $dispatched->eventId === $event->eventId
            && $dispatched->editionId === $event->editionId
            && $dispatched->roundId === null
            && $dispatched->versionNumber === 1,
    );
});

it('names the volunteer who entered the result in the event and none for a system made result', function (): void {
    Event::fake([ResultOpenedForReview::class]);
    $event = VerificationWorld::event();
    $volunteerId = VerificationWorld::volunteerId();
    $byVolunteer = VerificationWorld::version($event, createdBy: $volunteerId);
    $bySystem = VerificationWorld::version(VerificationWorld::event(), bySystem: true);
    $tabulator = Users::tabulator();

    verificationOpenAction()->execute($tabulator, new OpenResultData($byVolunteer, 1));
    verificationOpenAction()->execute($tabulator, new OpenResultData($bySystem, 1));

    Event::assertDispatched(
        ResultOpenedForReview::class,
        static fn (ResultOpenedForReview $dispatched): bool => $dispatched->versionId === $byVolunteer && $dispatched->volunteerUserId === $volunteerId,
    );
    Event::assertDispatched(
        ResultOpenedForReview::class,
        static fn (ResultOpenedForReview $dispatched): bool => $dispatched->versionId === $bySystem && $dispatched->volunteerUserId === null,
    );
});

it('sets the claim expiry from the claim minutes setting', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    app()->instance(SettingsReader::class, FixedSettings::claimMinutes(25));
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    verificationOpenAction()->execute(Users::tabulator(), new OpenResultData($versionId, 1));

    expect(Claim::query()->sole()->expires_at->toIso8601String())->toBe('2026-12-14T06:25:00+00:00');
});

it('opens a round result the same way', function (): void {
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    $versionId = VerificationWorld::version($event, roundId: $roundId);

    $opened = verificationOpenAction()->execute(Users::tabulator(), new OpenResultData($versionId, 1));

    expect($opened->roundId)->toBe($roundId);
    expect($opened->state)->toBe(VersionState::UnderReview);
});

it('refuses a second member while the first claim is running and tells who is waiting', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    verificationOpenAction()->execute(Users::tabulator(), new OpenResultData($versionId, 1));

    $exception = Thrown::by(
        fn (): ResultVersionData => verificationOpenAction()->execute(Users::tabulator(), new OpenResultData($versionId, 1)),
        ClaimHeldException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'under_review']);
    expect($exception->problemType()->status())->toBe(409);
    expect($exception->problemExtensions()['claim_expires_at'] ?? null)->toBe('2026-12-14T06:10:00+00:00');
    expect(Claim::query()->count())->toBe(1);
    expect(Decision::query()->count())->toBe(1);
});

it('lets the member who holds the claim open the result again without changing anything', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $tabulator = Users::tabulator();

    verificationOpenAction()->execute($tabulator, new OpenResultData($versionId, 1));
    $again = verificationOpenAction()->execute($tabulator, new OpenResultData($versionId, 1));

    expect($again->state)->toBe(VersionState::UnderReview);
    expect(Claim::query()->count())->toBe(1);
    expect(Decision::query()->count())->toBe(1);
    expect(AuditRows::actions())->toBe(['result.opened']);
});

it('releases an expired claim of another member and claims the result for the new member', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $first = Users::tabulator();
    $second = Users::tabulator();

    verificationOpenAction()->execute($first, new OpenResultData($versionId, 1));
    $clock->advance('+11 minutes');

    $opened = verificationOpenAction()->execute($second, new OpenResultData($versionId, 1));

    expect($opened->state)->toBe(VersionState::UnderReview);
    expect(Claim::query()->sole()->claimed_by)->toBe($second->id);

    $decisions = Decision::query()->orderBy('id')->get();

    expect($decisions->map(static fn (Decision $decision): VerificationDecision => $decision->decision)->all())
        ->toBe([VerificationDecision::Opened, VerificationDecision::ClaimExpired, VerificationDecision::Opened]);
    expect(Decision::query()->where('decision', VerificationDecision::ClaimExpired->value)->sole()->decided_by)->toBeNull();
    expect(AuditRows::actions())->toBe(['result.opened', 'result.claim_expired', 'result.opened']);
    expect(AuditRows::all('result.claim_expired')[0]['actor_type'])->toBe('system');
});

it('answers already handled when the version number is stale', function (): void {
    $event = VerificationWorld::event();
    VerificationWorld::version($event, VersionState::Superseded);
    $newest = VerificationWorld::version($event, number: 2);

    $exception = Thrown::by(
        fn (): ResultVersionData => verificationOpenAction()->execute(Users::tabulator(), new OpenResultData($newest, 1)),
        VersionConflictException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 2, 'state' => 'submitted']);
    expect(Claim::query()->count())->toBe(0);
});

it('refuses a result that is no longer waiting for review', function (VersionState $state): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, $state);

    $exception = Thrown::by(
        fn (): ResultVersionData => verificationOpenAction()->execute(Users::tabulator(), new OpenResultData($versionId, 1)),
        VersionConflictException::class,
    );

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => $state->value]);
    expect(Claim::query()->count())->toBe(0);
    expect(Decision::query()->count())->toBe(0);
})->with([
    'approved' => VersionState::Approved,
    'rejected' => VersionState::Rejected,
    'locked' => VersionState::Locked,
    'superseded' => VersionState::Superseded,
]);

it('answers not found for a result that does not exist', function (): void {
    $exception = Thrown::by(
        fn (): ResultVersionData => verificationOpenAction()->execute(Users::tabulator(), new OpenResultData(999999, 1)),
        NotFoundException::class,
    );

    expect($exception->problemType()->status())->toBe(404);
});

it('refuses every actor but a COA member and writes a denied attempt', function (string $name): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    Thrown::by(
        fn (): ResultVersionData => verificationOpenAction()->execute(Users::named($name), new OpenResultData($versionId, 1)),
        ForbiddenException::class,
    );

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['subject_type'])->toBe('result_version');
    expect($denied[0]['subject_id'])->toBe($versionId);
    expect($denied[0]['reason'])->toBe('verification.open');
    expect(Claim::query()->count())->toBe(0);
    expect(VerificationWorld::stateOf($versionId))->toBe('submitted');
})->with([
    'admin' => 'admin',
    'organizer' => 'organizer',
    'publication' => 'publication',
    'volunteer' => 'volunteer',
    'system' => 'system',
    'judge' => 'judge',
]);

it('treats a COA actor without an account id as unauthorised', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    Thrown::by(
        fn (): ResultVersionData => verificationOpenAction()->execute(new ActorData(Users::tabulator()->kind, null, Role::Tabulator, 'Nameless'), new OpenResultData($versionId, 1)),
        ForbiddenException::class,
    );

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
});

it('changes nothing when the audit row of the transition cannot be written', function (): void {
    Event::fake([ResultOpenedForReview::class]);
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::ResultOpened));

    expect(fn (): ResultVersionData => verificationOpenAction()->execute(Users::tabulator(), new OpenResultData($versionId, 1)))->toThrow(RuntimeException::class);

    expect(VerificationWorld::stateOf($versionId))->toBe('submitted');
    expect(Claim::query()->count())->toBe(0);
    expect(Decision::query()->count())->toBe(0);
    Event::assertNotDispatched(ResultOpenedForReview::class);
});
