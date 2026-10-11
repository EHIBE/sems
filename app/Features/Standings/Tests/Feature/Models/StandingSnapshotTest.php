<?php

declare(strict_types=1);

use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\StandingSnapshotFactory;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

it('casts the view, the computation time and the payload', function (): void {
    $snapshot = StandingSnapshotFactory::new()->forView(StandingView::Projected)->withPayload(['schema_version' => 1, 'rows' => [], 'events' => []])->createOne();
    $fresh = StandingSnapshot::query()->findOrFail($snapshot->id);

    expect($fresh->view)->toBe(StandingView::Projected);
    expect($fresh->computed_at)->toBeInstanceOf(CarbonImmutable::class);
    expect(CanonicalJson::of($fresh->rows))->toBe(CanonicalJson::of(['schema_version' => 1, 'rows' => [], 'events' => []]));
    expect($fresh->inputs_hash)->toHaveLength(64);
    expect($fresh->created_at)->toBeInstanceOf(CarbonImmutable::class);
});

it('refuses to change a snapshot', function (): void {
    $snapshot = StandingSnapshotFactory::new()->createOne();
    $snapshot->inputs_hash = str_repeat('0', 64);

    Thrown::by(static function () use ($snapshot): void {
        $snapshot->save();
    }, ImmutableRecordException::class);

    expect(StandingSnapshot::query()->findOrFail($snapshot->id)->inputs_hash)->not->toBe(str_repeat('0', 64));
});

it('refuses to delete a snapshot', function (): void {
    $snapshot = StandingSnapshotFactory::new()->createOne();

    Thrown::by(static function () use ($snapshot): void {
        $snapshot->delete();
    }, ImmutableRecordException::class);

    expect(StandingSnapshot::query()->count())->toBe(1);
});

it('fills only the columns the fillable list names and refuses the rest', function (): void {
    $snapshot = new StandingSnapshot;
    $snapshot->fill(['inputs_hash' => 'abc']);

    expect($snapshot->getAttributes())->toBe(['inputs_hash' => 'abc']);
    expect(static fn (): StandingSnapshot => (new StandingSnapshot)->fill(['id' => 99, 'created_at' => '2000-01-01 00:00:00']))->toThrow(MassAssignmentException::class);
});

it('needs an existing edition', function (): void {
    $attempt = static function (): void {
        StandingSnapshotFactory::new()->forEdition(999_999)->create();
    };

    expect($attempt)->toThrow(QueryException::class);
});

it('finds the latest snapshot of an edition and view by computation time, then by id', function (): void {
    $edition = EditionFactory::new()->createOne();
    $other = EditionFactory::new()->createOne();
    $factory = StandingSnapshotFactory::new()->forEdition($edition->id);
    $moment = CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC');

    $factory->computedAt($moment)->createOne();
    $newest = $factory->computedAt($moment->addMinute())->createOne();
    $sameSecond = $factory->computedAt($moment->addMinute())->createOne();
    $factory->forView(StandingView::Projected)->computedAt($moment->addHour())->createOne();
    StandingSnapshotFactory::new()->forEdition($other->id)->computedAt($moment->addDay())->createOne();

    expect(StandingSnapshot::latestFor($edition->id, StandingView::Official)?->id)->toBe($sameSecond->id);
    expect($sameSecond->id)->toBeGreaterThan($newest->id);
    expect(StandingSnapshot::latestFor($edition->id, StandingView::Released))->toBeNull();
    expect(StandingSnapshot::latestFor(999_999, StandingView::Official))->toBeNull();
});
