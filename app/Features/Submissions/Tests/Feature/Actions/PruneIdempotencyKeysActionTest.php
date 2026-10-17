<?php

declare(strict_types=1);

use App\Features\Submissions\Actions\PruneIdempotencyKeysAction;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Models\IdempotencyKey;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\IdempotencyKeyFactory;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Thrown;

beforeEach(function (): void {
    SubmissionsWorld::freezeClock('2026-12-21 06:00:00');
});

it('deletes the keys that have expired and keeps the others', function (): void {
    $expired = IdempotencyKeyFactory::new()->expiredAt(CarbonImmutable::parse('2026-12-21 05:59:59', 'UTC'))->createOne();
    $boundary = IdempotencyKeyFactory::new()->expiredAt(CarbonImmutable::parse('2026-12-21 06:00:00', 'UTC'))->createOne();
    $alive = IdempotencyKeyFactory::new()->expiredAt(CarbonImmutable::parse('2026-12-21 06:00:01', 'UTC'))->createOne();

    $deleted = app(PruneIdempotencyKeysAction::class)->execute(ActorData::system());

    expect($deleted)->toBe(2);
    expect(IdempotencyKey::query()->whereKey($expired->id)->exists())->toBeFalse()
        ->and(IdempotencyKey::query()->whereKey($boundary->id)->exists())->toBeFalse()
        ->and(IdempotencyKey::query()->whereKey($alive->id)->exists())->toBeTrue();
});

it('returns zero when nothing has expired', function (): void {
    IdempotencyKeyFactory::new()->expiredAt(CarbonImmutable::parse('2026-12-28 06:00:00', 'UTC'))->createOne();

    expect(app(PruneIdempotencyKeysAction::class)->execute(ActorData::system()))->toBe(0);
});

it('is refused to every user role and leaves an audit row', function (Role $role): void {
    $key = IdempotencyKeyFactory::new()->expiredAt(CarbonImmutable::parse('2026-12-01 00:00:00', 'UTC'))->createOne();
    $actor = SubmissionsWorld::user($role);

    Thrown::by(fn () => app(PruneIdempotencyKeysAction::class)->execute($actor), ForbiddenException::class);

    expect(IdempotencyKey::query()->whereKey($key->id)->exists())->toBeTrue();
    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
})->with([Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('runs from the console command as the system', function (): void {
    IdempotencyKeyFactory::new()->expiredAt(CarbonImmutable::parse('2026-12-01 00:00:00', 'UTC'))->createOne();
    IdempotencyKeyFactory::new()->expiredAt(CarbonImmutable::parse('2026-12-28 06:00:00', 'UTC'))->createOne();

    $exitCode = Artisan::call('sems:idempotency:prune');

    expect($exitCode)->toBe(0);
    expect(Artisan::output())->toContain('Pruned 1 idempotency keys.');
    expect(IdempotencyKey::query()->count())->toBe(1);
});
