<?php

declare(strict_types=1);

use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\Models\Queries\EloquentStandingsQuery;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Policies\StandingsPolicy;
use Illuminate\Support\Facades\Gate;

it('binds the standings query to its Eloquent implementation', function (): void {
    expect(app(StandingsQuery::class))->toBeInstanceOf(EloquentStandingsQuery::class);
});

it('registers the standings policy for the snapshot model', function (): void {
    expect(Gate::getPolicyFor(StandingSnapshot::class) instanceof StandingsPolicy)->toBeTrue();
});
