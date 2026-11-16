<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\DeliberationCloseGuard;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\Models\Queries\EloquentDeliberationCloseGuard;
use App\Features\Standings\Models\Queries\EloquentStandingsQuery;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Policies\StandingsPolicy;
use Database\Factories\DeliberationFactory;
use Database\Factories\EditionFactory;
use Illuminate\Support\Facades\Gate;

it('binds the standings query to its Eloquent implementation', function (): void {
    expect(app(StandingsQuery::class))->toBeInstanceOf(EloquentStandingsQuery::class);
});

it('answers the edition close guard from the deliberation of the edition', function (): void {
    $guard = app(DeliberationCloseGuard::class);
    $open = DeliberationFactory::new()->createOne();
    $finalized = DeliberationFactory::new()->finalized()->createOne();
    $none = EditionFactory::new()->createOne();

    expect($guard)->toBeInstanceOf(EloquentDeliberationCloseGuard::class)
        ->and($guard->isDeliberating($open->edition_id))->toBeTrue()
        ->and($guard->isDeliberating($finalized->edition_id))->toBeFalse()
        ->and($guard->isDeliberating($none->id))->toBeFalse();
});

it('registers the standings policy for the snapshot model', function (): void {
    expect(Gate::getPolicyFor(StandingSnapshot::class) instanceof StandingsPolicy)->toBeTrue();
});
