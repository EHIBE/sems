<?php

declare(strict_types=1);

namespace App\Features\Events\Providers;

use App\Features\Editions\Contracts\EditionScoringFacts;
use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Events\Actions\CopyEventsToRehearsalAction;
use App\Features\Events\Actions\CopyVolunteersToRehearsalAction;
use App\Features\Events\Actions\PurgeEventPointersAction;
use App\Features\Events\Contracts\EventAvailability;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\Contracts\EventSpans;
use App\Features\Events\Contracts\JudgeScoreGuard;
use App\Features\Events\Contracts\PublicSchedule;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Models\Queries\EloquentEditionScoringFacts;
use App\Features\Events\Models\Queries\EloquentEventAvailability;
use App\Features\Events\Models\Queries\EloquentEventCatalog;
use App\Features\Events\Models\Queries\EloquentEventsForVolunteer;
use App\Features\Events\Models\Queries\EloquentEventSpans;
use App\Features\Events\Models\Queries\EloquentTieBreakParameterOptions;
use App\Features\Events\Models\Queries\NoEventResults;
use App\Features\Events\Models\Queries\NoJudgeScores;
use App\Features\Events\Models\Queries\NoRoundSchedule;
use App\Features\Events\Models\Queries\PublicScheduleQuery;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Policies\EventEntryPolicy;
use App\Features\Events\Policies\EventPolicy;
use App\Features\Events\Policies\EventSessionPolicy;
use App\Features\Events\Policies\PointsTablePolicy;
use App\Features\Events\Policies\VolunteerAssignmentPolicy;
use App\Shared\Http\ApiRouteGroup;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

final class EventsFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EventCatalog::class, EloquentEventCatalog::class);
        $this->app->bind(EventsForVolunteer::class, EloquentEventsForVolunteer::class);
        $this->app->bind(EventAvailability::class, EloquentEventAvailability::class);
        $this->app->bind(PublicSchedule::class, PublicScheduleQuery::class);
        $this->app->bind(EventResultGuard::class, NoEventResults::class);
        $this->app->bind(JudgeScoreGuard::class, NoJudgeScores::class);
        $this->app->bind(RoundSchedule::class, NoRoundSchedule::class);
        $this->app->bind(EventSpans::class, EloquentEventSpans::class);
        $this->app->bind(TieBreakParameterOptions::class, EloquentTieBreakParameterOptions::class);
        $this->app->bind(EditionScoringFacts::class, EloquentEditionScoringFacts::class);

        $this->app->tag([PurgeEventPointersAction::class], RehearsalPurger::class);
        $this->app->tag([CopyEventsToRehearsalAction::class, CopyVolunteersToRehearsalAction::class], RehearsalCopier::class);
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(Event::class, EventPolicy::class);
        $gate->policy(EventSession::class, EventSessionPolicy::class);
        $gate->policy(EventEntry::class, EventEntryPolicy::class);
        $gate->policy(PointsTableRow::class, PointsTablePolicy::class);
        $gate->policy(VolunteerAssignment::class, VolunteerAssignmentPolicy::class);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php');

        $this->loadRoutesFrom(__DIR__.'/../Api/public-routes.php');
    }
}
