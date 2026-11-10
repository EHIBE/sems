<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\Actions\ExpireClaimsAction;
use App\Features\Verification\Actions\ReleaseClaimAction;
use App\Features\Verification\DTOs\ReleaseClaimData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\FailingAuditRecorder;
use App\Features\Verification\Tests\Support\Problems;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use Database\Factories\ClaimFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Thrown;

it('lets the holder release the claim and sends the result back to the queue', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open($tabulator, $versionId);

    $released = resolve(ReleaseClaimAction::class)->execute($tabulator, new ReleaseClaimData($versionId, 1));

    expect($released->state)->toBe(VersionState::Submitted);
    expect(Claim::query()->count())->toBe(0);

    $decision = Decision::query()->where('decision', VerificationDecision::ClaimExpired->value)->sole();

    expect($decision->decided_by)->toBe($tabulator->id);
    expect($decision->from_state)->toBe(VersionState::UnderReview);
    expect($decision->to_state)->toBe(VersionState::Submitted);
    expect(AuditRows::actions())->toBe(['result.opened', 'result.claim_expired']);
});

it('refuses another member while the claim is running and accepts the release after it expired', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $versionId);
    $other = Users::tabulator();

    Thrown::by(fn () => resolve(ReleaseClaimAction::class)->execute($other, new ReleaseClaimData($versionId, 1)), ClaimHeldException::class);

    expect(Claim::query()->count())->toBe(1);

    $clock->advance('+10 minutes');
    $released = resolve(ReleaseClaimAction::class)->execute($other, new ReleaseClaimData($versionId, 1));

    expect($released->state)->toBe(VersionState::Submitted);
    expect(Decision::query()->where('decision', VerificationDecision::ClaimExpired->value)->sole()->decided_by)->toBe($other->id);
});

it('refuses to release a result that is not under review', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    $exception = Thrown::by(fn () => resolve(ReleaseClaimAction::class)->execute(Users::tabulator(), new ReleaseClaimData($versionId, 1)), VersionConflictException::class);

    expect(Problems::current($exception))->toBe(['version_number' => 1, 'state' => 'submitted']);
});

it('refuses every actor but a COA member to release a claim', function (string $name): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $versionId);

    Thrown::by(fn () => resolve(ReleaseClaimAction::class)->execute(Users::named($name), new ReleaseClaimData($versionId, 1)), ForbiddenException::class);

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);

it('sends every result with an expired claim back to the queue', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $expired = VerificationWorld::version($event);
    $running = VerificationWorld::version(VerificationWorld::event(), number: 1);
    VerificationWorld::open(Users::tabulator(), $expired);
    $clock->advance('+6 minutes');
    VerificationWorld::open(Users::tabulator(), $running);
    $clock->advance('+5 minutes');

    $result = resolve(ExpireClaimsAction::class)->execute(ActorData::system());

    expect($result->released)->toBe(1);
    expect($result->discarded)->toBe(0);
    expect($result->conflicted)->toBe(0);
    expect(VerificationWorld::stateOf($expired))->toBe('submitted');
    expect(VerificationWorld::stateOf($running))->toBe('under_review');
    expect(Claim::query()->pluck('result_version_id')->all())->toBe([$running]);

    $decision = Decision::query()->where('decision', VerificationDecision::ClaimExpired->value)->sole();

    expect($decision->result_version_id)->toBe($expired);
    expect($decision->decided_by)->toBeNull();
    expect(AuditRows::all('result.claim_expired')[0]['actor_type'])->toBe('system');
});

it('leaves a claim alone until the minute it expires', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $versionId);
    $clock->advance('+9 minutes 59 seconds');

    expect(resolve(ExpireClaimsAction::class)->execute(ActorData::system())->released)->toBe(0);

    $clock->advance('+1 second');

    expect(resolve(ExpireClaimsAction::class)->execute(ActorData::system())->released)->toBe(1);
});

it('drops a stale claim of a result that is no longer under review without a transition', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, VersionState::Approved);
    ClaimFactory::new()->forVersion($versionId)->heldBy(UserFactory::new()->tabulator()->createOne()->id)->claimedAt($clock->now()->subMinutes(30))->createOne();

    $result = resolve(ExpireClaimsAction::class)->execute(ActorData::system());

    expect($result->released)->toBe(0);
    expect($result->discarded)->toBe(1);
    expect(Claim::query()->count())->toBe(0);
    expect(VerificationWorld::stateOf($versionId))->toBe('approved');
    expect(Decision::query()->count())->toBe(0);
});

it('does nothing when no claim has expired', function (): void {
    $result = resolve(ExpireClaimsAction::class)->execute(ActorData::system());

    expect([$result->released, $result->discarded, $result->conflicted])->toBe([0, 0, 0]);
});

it('keeps the claim and the state when the release cannot be audited', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $versionId);
    $clock->advance('+11 minutes');
    app()->instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::ResultClaimExpired));

    expect(fn () => resolve(ExpireClaimsAction::class)->execute(ActorData::system()))->toThrow(RuntimeException::class);

    expect(VerificationWorld::stateOf($versionId))->toBe('under_review');
    expect(Claim::query()->count())->toBe(1);
    expect(Decision::query()->count())->toBe(1);
});

it('refuses everyone but the system to expire claims', function (string $name): void {
    Thrown::by(fn () => resolve(ExpireClaimsAction::class)->execute(Users::named($name)), ForbiddenException::class);

    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
})->with(['admin', 'organizer', 'tabulator', 'publication', 'volunteer', 'judge']);

it('expires claims from the console command', function (): void {
    $clock = VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $versionId);
    $clock->advance('+12 minutes');

    $exitCode = Artisan::call('sems:verification:expire-claims');

    expect($exitCode)->toBe(0);
    expect(Artisan::output())->toContain('Released 1 claims');
    expect(VerificationWorld::stateOf($versionId))->toBe('submitted');
});
