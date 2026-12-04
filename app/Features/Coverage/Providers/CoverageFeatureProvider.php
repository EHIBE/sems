<?php

declare(strict_types=1);

namespace App\Features\Coverage\Providers;

use App\Features\Coverage\Contracts\CoverageBoard;
use App\Features\Coverage\Models\CoverageAssignment;
use App\Features\Coverage\Models\PublicationStaff;
use App\Features\Coverage\Models\Queries\EloquentCoverageBoard;
use App\Features\Coverage\Models\RoundEditorialStatus;
use App\Features\Coverage\Policies\CoverageAssignmentPolicy;
use App\Features\Coverage\Policies\PublicationStaffPolicy;
use App\Features\Coverage\Policies\RoundEditorialStatusPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class CoverageFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CoverageBoard::class, EloquentCoverageBoard::class);
    }

    public function boot(): void
    {
        Gate::policy(PublicationStaff::class, PublicationStaffPolicy::class);
        Gate::policy(CoverageAssignment::class, CoverageAssignmentPolicy::class);
        Gate::policy(RoundEditorialStatus::class, RoundEditorialStatusPolicy::class);
    }
}
