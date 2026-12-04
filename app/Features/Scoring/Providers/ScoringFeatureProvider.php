<?php

declare(strict_types=1);

namespace App\Features\Scoring\Providers;

use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Scoring\Actions\CopyRoundsToRehearsalAction;
use App\Features\Scoring\Actions\PurgeRoundPointersAction;
use App\Features\Scoring\Contracts\BracketView;
use App\Features\Scoring\Contracts\MatchResults;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Contracts\RoundResults;
use App\Features\Scoring\Models\Queries\EloquentBracketView;
use App\Features\Scoring\Models\Queries\EloquentRoundCatalog;
use App\Features\Scoring\Models\Queries\EloquentRoundSchedule;
use App\Features\Scoring\Models\Queries\NoMatchResults;
use App\Features\Scoring\Models\Queries\NoRoundResults;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundPolicy;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

final class ScoringFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RoundCatalog::class, EloquentRoundCatalog::class);
        $this->app->bind(RoundResults::class, NoRoundResults::class);
        $this->app->bind(MatchResults::class, NoMatchResults::class);
        $this->app->bind(BracketView::class, EloquentBracketView::class);
        $this->app->tag([PurgeRoundPointersAction::class], RehearsalPurger::class);
        $this->app->tag([CopyRoundsToRehearsalAction::class], RehearsalCopier::class);
    }

    public function boot(Gate $gate): void
    {
        $this->app->bind(RoundSchedule::class, EloquentRoundSchedule::class);
        $gate->policy(Round::class, RoundPolicy::class);
    }
}
