<?php

declare(strict_types=1);

namespace App\Features\Judging\Providers;

use App\Features\Events\Contracts\JudgeScoreGuard;
use App\Features\Events\Events\JudgedEventSaved;
use App\Features\Judging\Actions\CopyJudgingToRehearsalAction;
use App\Features\Judging\Actions\PurgeJudgingAction;
use App\Features\Judging\Contracts\JudgeSeats;
use App\Features\Judging\Listeners\CreateJudgingSetupForEvent;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Models\Queries\EloquentJudgeScoreGuard;
use App\Features\Judging\Models\Queries\EloquentJudgeSeats;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Policies\JudgeAssignmentPolicy;
use App\Features\Judging\Policies\JudgePolicy;
use App\Features\Judging\Policies\JudgeScorePolicy;
use App\Features\Judging\Policies\JudgingSetupPolicy;
use App\Features\Judging\Policies\UnlockRequestPolicy;
use App\Shared\Http\ApiRouteGroup;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;

final class JudgingFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(JudgeSeats::class, EloquentJudgeSeats::class);
        $this->app->bind(JudgeScoreGuard::class, EloquentJudgeScoreGuard::class);
        $this->app->tag([PurgeJudgingAction::class], RehearsalPurger::class);
        $this->app->tag([CopyJudgingToRehearsalAction::class], RehearsalCopier::class);
    }

    public function boot(Gate $gate, Dispatcher $events): void
    {
        $gate->policy(JudgingSetup::class, JudgingSetupPolicy::class);
        $gate->policy(Judge::class, JudgePolicy::class);
        $gate->policy(JudgeAssignment::class, JudgeAssignmentPolicy::class);
        $gate->policy(JudgeScore::class, JudgeScorePolicy::class);
        $gate->policy(UnlockRequest::class, UnlockRequestPolicy::class);

        $events->listen(JudgedEventSaved::class, CreateJudgingSetupForEvent::class);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php');
    }
}
