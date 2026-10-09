<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Models\Edition;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('allows only one active real edition at the storage level', function (): void {
    Edition::factory()->real()->active()->create();

    expect(fn () => Edition::factory()->real()->active()->create())->toThrow(UniqueConstraintViolationException::class);
    assertDatabaseCount('editions', 1);
});

it('allows any number of draft and closed real editions beside the active one', function (): void {
    Edition::factory()->real()->active()->create();
    Edition::factory()->real()->draft()->count(2)->create();
    Edition::factory()->real()->closed()->count(3)->create();

    assertDatabaseCount('editions', 6);
});

it('allows any number of active rehearsal editions, with or without an active real edition', function (): void {
    Edition::factory()->rehearsal()->active()->count(3)->create();
    Edition::factory()->real()->active()->create();

    expect(Edition::query()->where('kind', EditionKind::Rehearsal)->where('status', EditionStatus::Active)->count())->toBe(3);
});

it('refuses to make a second real edition active through an update', function (): void {
    Edition::factory()->real()->active()->create();
    $draft = Edition::factory()->real()->draft()->createOne();

    expect(fn () => $draft->update(['status' => EditionStatus::Active]))->toThrow(UniqueConstraintViolationException::class);
    assertDatabaseHas('editions', ['id' => $draft->id, 'status' => 'draft']);
});

it('derives the active real slot from the kind and the status', function (EditionKind $kind, EditionStatus $status, ?int $slot): void {
    $edition = Edition::factory()->createOne(['kind' => $kind, 'status' => $status]);

    expect(DB::table('editions')->where('id', $edition->id)->value('active_real_slot'))->toBe($slot);
})->with([
    'active real' => [EditionKind::Real, EditionStatus::Active, 1],
    'draft real' => [EditionKind::Real, EditionStatus::Draft, null],
    'closed real' => [EditionKind::Real, EditionStatus::Closed, null],
    'active rehearsal' => [EditionKind::Rehearsal, EditionStatus::Active, null],
    'draft rehearsal' => [EditionKind::Rehearsal, EditionStatus::Draft, null],
]);

it('frees and takes the active real slot when the status moves', function (): void {
    $edition = Edition::factory()->real()->draft()->createOne();

    $edition->update(['status' => EditionStatus::Active]);

    expect(DB::table('editions')->where('id', $edition->id)->value('active_real_slot'))->toBe(1);

    $edition->update(['status' => EditionStatus::Closed]);
    expect(DB::table('editions')->where('id', $edition->id)->value('active_real_slot'))->toBeNull();
});

it('builds draft real editions by default and applies each factory state', function (): void {
    $default = Edition::factory()->createOne();

    expect($default->kind)->toBe(EditionKind::Real)
        ->and($default->status)->toBe(EditionStatus::Draft)
        ->and($default->release_delay_minutes)->toBe(120);

    expect(Edition::factory()->rehearsal()->createOne()->kind)->toBe(EditionKind::Rehearsal)
        ->and(Edition::factory()->real()->createOne()->kind)->toBe(EditionKind::Real)
        ->and(Edition::factory()->active()->rehearsal()->createOne()->status)->toBe(EditionStatus::Active)
        ->and(Edition::factory()->closed()->createOne()->status)->toBe(EditionStatus::Closed)
        ->and(Edition::factory()->draft()->createOne()->status)->toBe(EditionStatus::Draft)
        ->and(Edition::factory()->withReleaseDelay(45)->createOne()->release_delay_minutes)->toBe(45);
});

it('stores the dates as plain dates', function (): void {
    $edition = Edition::factory()->createOne(['starts_on' => '2026-12-12', 'ends_on' => CarbonImmutable::parse('2026-12-19 15:30:00')]);

    assertDatabaseHas('editions', ['id' => $edition->id, 'starts_on' => '2026-12-12', 'ends_on' => '2026-12-19']);
    expect($edition->refresh()->starts_on)->toBeInstanceOf(CarbonImmutable::class)
        ->and($edition->ends_on->toDateString())->toBe('2026-12-19')
        ->and($edition->ends_on->format('H:i:s'))->toBe('00:00:00');
});

it('maps every stored field into the edition data object', function (): void {
    $edition = Edition::factory()->rehearsal()->active()->withReleaseDelay(30)->createOne([
        'name' => 'Training run',
        'year' => 2026,
        'starts_on' => '2026-11-28',
        'ends_on' => '2026-12-05',
    ]);

    $data = $edition->toData();

    expect($data)->toBeInstanceOf(EditionData::class)
        ->and($data->id)->toBe($edition->id)
        ->and($data->name)->toBe('Training run')
        ->and($data->year)->toBe(2026)
        ->and($data->startsOn->toDateString())->toBe('2026-11-28')
        ->and($data->endsOn->toDateString())->toBe('2026-12-05')
        ->and($data->status)->toBe(EditionStatus::Active)
        ->and($data->kind)->toBe(EditionKind::Rehearsal)
        ->and($data->releaseDelayMinutes)->toBe(30)
        ->and($data->isRehearsal())->toBeTrue();
});

it('lists the audited values with dates as plain strings', function (): void {
    $edition = Edition::factory()->createOne(['name' => 'Intramurals 2026']);

    expect($edition->auditValues())->toBe([
        'name' => 'Intramurals 2026',
        'year' => 2026,
        'starts_on' => '2026-12-12',
        'ends_on' => '2026-12-19',
        'kind' => 'real',
        'status' => 'draft',
        'release_delay_minutes' => 120,
    ]);
});

it('does not let a mass assignment set the generated slot or the id', function (string $attribute): void {
    expect(fn () => Edition::query()->create([
        'name' => 'Forged',
        'year' => 2026,
        'starts_on' => '2026-12-12',
        'ends_on' => '2026-12-19',
        'status' => 'draft',
        'kind' => 'real',
        'release_delay_minutes' => 120,
        $attribute => 1,
    ]))->toThrow(MassAssignmentException::class);
    assertDatabaseCount('editions', 0);
})->with(['active_real_slot', 'id']);
