<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Authorization\Role;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\ClaimFactory;
use Database\Factories\DecisionFactory;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

it('keeps a decision as it was written and refuses to change or delete it', function (): void {
    $decision = DecisionFactory::new()->forVersion(VerificationWorld::version(VerificationWorld::event()))->createOne();

    expect(fn () => $decision->update(['reason' => 'Changed afterwards']))->toThrow(ImmutableRecordException::class);
    expect(fn () => $decision->delete())->toThrow(ImmutableRecordException::class);
    expect(fn () => $decision->forceFill(['decision' => VerificationDecision::Rejected])->save())->toThrow(ImmutableRecordException::class);
    expect(Decision::query()->count())->toBe(1);
    expect(Decision::query()->findOrFail($decision->id)->decision)->toBe(VerificationDecision::Opened);
});

it('stores a decision with its enum states and its creation time and nothing to update', function (): void {
    $versionId = VerificationWorld::version(VerificationWorld::event());
    $at = CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC');

    $stored = DecisionFactory::new()->forVersion($versionId)->of(VerificationDecision::Rejected, VersionState::UnderReview, VersionState::Rejected, 'Not clear.')->at($at)->createOne();
    $loaded = Decision::query()->findOrFail($stored->id);

    expect($loaded->decision)->toBe(VerificationDecision::Rejected);
    expect($loaded->from_state)->toBe(VersionState::UnderReview);
    expect($loaded->to_state)->toBe(VersionState::Rejected);
    expect($loaded->reason)->toBe('Not clear.');
    expect($loaded->created_at->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
    expect(Decision::UPDATED_AT)->toBeNull();
});

it('maps a decision to its data object', function (): void {
    $versionId = VerificationWorld::version(VerificationWorld::event());
    $tabulator = Users::with(Role::Tabulator);
    $stored = DecisionFactory::new()->forVersion($versionId)->decidedBy($tabulator->toActorData()->id)->note('A note.')->createOne();

    $data = Decision::query()->findOrFail($stored->id)->toData();

    expect($data->id)->toBe($stored->id);
    expect($data->resultVersionId)->toBe($versionId);
    expect($data->decidedBy)->toBe($tabulator->toActorData()->id);
    expect($data->decision)->toBe(VerificationDecision::Note);
    expect($data->fromState)->toBeNull();
    expect($data->toState)->toBeNull();
    expect($data->reason)->toBe('A note.');
});

it('allows one claim per result and drops the rows with a plain delete', function (): void {
    $versionId = VerificationWorld::version(VerificationWorld::event(), VersionState::UnderReview);
    ClaimFactory::new()->forVersion($versionId)->createOne();

    expect(fn () => ClaimFactory::new()->forVersion($versionId)->createOne())->toThrow(UniqueConstraintViolationException::class);

    Claim::query()->where('result_version_id', $versionId)->delete();

    expect(Claim::query()->count())->toBe(0);
});

it('knows when a claim has expired and who holds it', function (): void {
    $at = CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC');
    $versionId = VerificationWorld::version(VerificationWorld::event(), VersionState::UnderReview);
    $claim = ClaimFactory::new()->forVersion($versionId)->claimedAt($at, 10)->createOne();
    $loaded = Claim::query()->findOrFail($claim->id);

    expect($loaded->hasExpiredAt($at->addMinutes(9)->addSeconds(59)))->toBeFalse();
    expect($loaded->hasExpiredAt($at->addMinutes(10)))->toBeTrue();
    expect($loaded->hasExpiredAt($at->addHour()))->toBeTrue();
    expect($loaded->isHeldBy($loaded->claimed_by))->toBeTrue();
    expect($loaded->isHeldBy($loaded->claimed_by + 1))->toBeFalse();
});

it('cannot keep a claim or a decision for a result that does not exist', function (): void {
    expect(fn () => ClaimFactory::new()->forVersion(999999)->createOne())->toThrow(QueryException::class);
    expect(fn () => DecisionFactory::new()->forVersion(999999)->createOne())->toThrow(QueryException::class);
    expect(DB::table('verification_claims')->count())->toBe(0);
});

it('refuses to fill a column that is not listed', function (): void {
    $versionId = VerificationWorld::version(VerificationWorld::event());
    $decision = new Decision;

    expect(fn () => $decision->fill(['result_version_id' => $versionId, 'id' => 77]))->toThrow(MassAssignmentException::class);
    expect(fn () => (new Claim)->fill(['result_version_id' => $versionId, 'created_at' => 'now']))->toThrow(MassAssignmentException::class);
});
