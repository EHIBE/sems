<?php

declare(strict_types=1);

namespace App\Features\Submissions\Providers;

use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Scoring\Contracts\MatchResults;
use App\Features\Scoring\Contracts\RoundResults;
use App\Features\Submissions\Actions\PurgeResultsAction;
use App\Features\Submissions\Console\PruneIdempotencyKeysCommand;
use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\Contracts\PendingForfeitReports;
use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Submissions\Contracts\ReleasableResults;
use App\Features\Submissions\Contracts\ResultSummaries;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\Contracts\VersionAttachments;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\IdempotencyKey;
use App\Features\Submissions\Models\Queries\EloquentEventResultGuard;
use App\Features\Submissions\Models\Queries\EloquentMatchResults;
use App\Features\Submissions\Models\Queries\EloquentOfficialResults;
use App\Features\Submissions\Models\Queries\EloquentPendingForfeitReports;
use App\Features\Submissions\Models\Queries\EloquentReleasableResults;
use App\Features\Submissions\Models\Queries\EloquentResultSummaries;
use App\Features\Submissions\Models\Queries\EloquentResultVersions;
use App\Features\Submissions\Models\Queries\EloquentRoundResults;
use App\Features\Submissions\Models\Queries\EloquentVersionAttachments;
use App\Features\Submissions\Models\Queries\NoRejectionReasons;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\AttachmentPolicy;
use App\Features\Submissions\Policies\ForfeitReportPolicy;
use App\Features\Submissions\Policies\IdempotencyKeyPolicy;
use App\Features\Submissions\Policies\ResultVersionPolicy;
use App\Shared\Http\ApiRouteGroup;
use App\Shared\Http\Middleware\EnsureUsableStaffAccount;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class SubmissionsFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ResultVersions::class, EloquentResultVersions::class);
        $this->app->bind(ResultSummaries::class, EloquentResultSummaries::class);
        $this->app->bind(OfficialResults::class, EloquentOfficialResults::class);
        $this->app->bind(ReleasableResults::class, EloquentReleasableResults::class);
        $this->app->bind(VersionAttachments::class, EloquentVersionAttachments::class);
        $this->app->bind(PendingForfeitReports::class, EloquentPendingForfeitReports::class);
        $this->app->bind(RejectionReasons::class, NoRejectionReasons::class);

        $this->app->tag([PurgeResultsAction::class], RehearsalPurger::class);
    }

    public function boot(Gate $gate): void
    {
        $this->app->bind(EventResultGuard::class, EloquentEventResultGuard::class);
        $this->app->bind(RoundResults::class, EloquentRoundResults::class);
        $this->app->bind(MatchResults::class, EloquentMatchResults::class);

        $gate->policy(ResultVersion::class, ResultVersionPolicy::class);
        $gate->policy(Attachment::class, AttachmentPolicy::class);
        $gate->policy(ForfeitReport::class, ForfeitReportPolicy::class);
        $gate->policy(IdempotencyKey::class, IdempotencyKeyPolicy::class);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php');

        Route::middleware(['web', 'auth', EnsureUsableStaffAccount::class])->group(__DIR__.'/../Api/staff-routes.php');

        $this->commands([PruneIdempotencyKeysCommand::class]);
    }
}
