<?php

declare(strict_types=1);

namespace App\Features\Verification\Providers;

use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Events\Contracts\PageantFinalists;
use App\Features\Standings\Events\SegmentDeductionsChanged;
use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Verification\Actions\PurgeVerificationAction;
use App\Features\Verification\Console\CheckQueueAgeCommand;
use App\Features\Verification\Console\ExpireClaimsCommand;
use App\Features\Verification\Contracts\PendingReviews;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Events\ResultReopened;
use App\Features\Verification\Listeners\ReleaseClaimOnSupersede;
use App\Features\Verification\Listeners\SubmitBracketRanking;
use App\Features\Verification\Listeners\SubmitPageantRanking;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Models\Queries\EloquentRejectionReasons;
use App\Features\Verification\Models\Queries\ReviewQueue;
use App\Features\Verification\Models\Queries\UnpublishedApprovedResults;
use App\Features\Verification\Policies\VerificationPolicy;
use App\Features\Verification\Support\PageantFinalistsReader;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class VerificationFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([PurgeVerificationAction::class], RehearsalPurger::class);
    }

    public function boot(Gate $gate): void
    {
        $this->app->bind(RejectionReasons::class, EloquentRejectionReasons::class);
        $this->app->bind(PendingReviews::class, ReviewQueue::class);
        $this->app->bind(PageantFinalists::class, PageantFinalistsReader::class);
        $this->app->bind(EditionCloseGuard::class, UnpublishedApprovedResults::class);

        $gate->policy(Decision::class, VerificationPolicy::class);

        Event::listen(ResultSubmitted::class, ReleaseClaimOnSupersede::class);
        Event::listen(ResultApproved::class, SubmitBracketRanking::class);
        Event::listen(ResultApproved::class, SubmitPageantRanking::class);
        Event::listen(ResultReopened::class, SubmitPageantRanking::class);
        Event::listen(SegmentDeductionsChanged::class, SubmitPageantRanking::class);

        $this->commands([ExpireClaimsCommand::class, CheckQueueAgeCommand::class]);
    }
}
