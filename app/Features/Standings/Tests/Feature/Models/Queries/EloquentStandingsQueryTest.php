<?php

declare(strict_types=1);

use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\CorruptSnapshotException;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\WorkedExamples;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\StandingSnapshotFactory;

it('returns nothing when no snapshot exists for the edition and view', function (): void {
    $edition = EditionFactory::new()->createOne();
    StandingSnapshotFactory::new()->forEdition($edition->id)->createOne();

    expect(app(StandingsQuery::class)->latest($edition->id, StandingView::Projected))->toBeNull();
    expect(app(StandingsQuery::class)->latest(999_999, StandingView::Official))->toBeNull();
});

it('rebuilds the standings and the counted rankings from the stored snapshot', function (): void {
    $world = StandingsWorld::standard();
    $world->approveExamples();

    $computed = app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official)[0];

    $stored = app(StandingsQuery::class)->latest($world->editionId, StandingView::Official);

    expect($stored)->toEqual($computed);
    expect(Scene::summaryOf($stored->rows ?? []))->toBe(WorkedExamples::exampleDSummary());
    expect($stored?->editionId)->toBe($world->editionId);
    expect($stored?->view)->toBe(StandingView::Official);
});

it('reads the newest snapshot of each view', function (): void {
    $edition = EditionFactory::new()->createOne();
    $moment = CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC');
    StandingSnapshotFactory::new()->forEdition($edition->id)->computedAt($moment)->withHash(str_repeat('1', 64))->createOne();
    StandingSnapshotFactory::new()->forEdition($edition->id)->computedAt($moment->addMinute())->withHash(str_repeat('2', 64))->createOne();
    StandingSnapshotFactory::new()->forEdition($edition->id)->forView(StandingView::Projected)->computedAt($moment->addHour())->withHash(str_repeat('3', 64))->createOne();

    $query = app(StandingsQuery::class);

    expect($query->latest($edition->id, StandingView::Official)?->inputsHash)->toBe(str_repeat('2', 64));
    expect($query->latest($edition->id, StandingView::Projected)?->inputsHash)->toBe(str_repeat('3', 64));
    expect($query->latest($edition->id, StandingView::Official)?->computedAt->equalTo($moment->addMinute()))->toBeTrue();
});

it('refuses a stored snapshot it cannot read instead of showing wrong standings', function (): void {
    $edition = EditionFactory::new()->createOne();
    StandingSnapshotFactory::new()->forEdition($edition->id)->withPayload(['schema_version' => 2, 'rows' => [], 'events' => []])->createOne();

    expect(fn () => app(StandingsQuery::class)->latest($edition->id, StandingView::Official))->toThrow(CorruptSnapshotException::class);
});
