<?php

declare(strict_types=1);

namespace App\Features\Scoring\Providers;

use App\Features\Scoring\Actions\PurgeRoundPointersAction;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Filament\Ssg\Support\CurrentEditionEvents;
use App\Features\Scoring\Models\Queries\EloquentRoundCatalog;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundPolicy;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

final class ScoringFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RoundCatalog::class, EloquentRoundCatalog::class);
        $this->app->scoped(CurrentEditionEvents::class);
        $this->app->tag([PurgeRoundPointersAction::class], RehearsalPurger::class);
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(Round::class, RoundPolicy::class);
    }
}
