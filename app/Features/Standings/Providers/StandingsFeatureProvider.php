<?php

declare(strict_types=1);

namespace App\Features\Standings\Providers;

use App\Features\Editions\Contracts\DeliberationCloseGuard;
use App\Features\Editions\Contracts\StandingsRefresh;
use App\Features\Standings\Actions\CopyAwardsToRehearsalAction;
use App\Features\Standings\Actions\PurgeDeductionReportsAction;
use App\Features\Standings\Actions\PurgeStandingsAction;
use App\Features\Standings\Contracts\DayPointsQuery;
use App\Features\Standings\Contracts\DeliberationQuery;
use App\Features\Standings\Contracts\PageantAwards;
use App\Features\Standings\Contracts\SegmentDeductions;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\Queries\EloquentDayPointsQuery;
use App\Features\Standings\Models\Queries\EloquentDeliberationCloseGuard;
use App\Features\Standings\Models\Queries\EloquentDeliberationQuery;
use App\Features\Standings\Models\Queries\EloquentPageantAwards;
use App\Features\Standings\Models\Queries\EloquentSegmentDeductions;
use App\Features\Standings\Models\Queries\EloquentStandingsQuery;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Policies\AwardPolicy;
use App\Features\Standings\Policies\DeductionReportPolicy;
use App\Features\Standings\Policies\StandingsPolicy;
use App\Features\Standings\Support\RecomputeAfterScoringChange;
use App\Shared\Http\Middleware\EnsureUsableStaffAccount;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class StandingsFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(StandingsQuery::class, EloquentStandingsQuery::class);
        $this->app->bind(DayPointsQuery::class, EloquentDayPointsQuery::class);
        $this->app->bind(StandingsRefresh::class, RecomputeAfterScoringChange::class);
        $this->app->bind(DeliberationCloseGuard::class, EloquentDeliberationCloseGuard::class);
        $this->app->bind(DeliberationQuery::class, EloquentDeliberationQuery::class);
        $this->app->bind(SegmentDeductions::class, EloquentSegmentDeductions::class);
        $this->app->bind(PageantAwards::class, EloquentPageantAwards::class);
        $this->app->tag([PurgeStandingsAction::class, PurgeDeductionReportsAction::class], RehearsalPurger::class);
        $this->app->tag([CopyAwardsToRehearsalAction::class], RehearsalCopier::class);
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(StandingSnapshot::class, StandingsPolicy::class);
        $gate->policy(Award::class, AwardPolicy::class);
        $gate->policy(DeductionReport::class, DeductionReportPolicy::class);

        Route::middleware(['web', 'auth', EnsureUsableStaffAccount::class])->group(__DIR__.'/../Api/staff-routes.php');
    }
}
