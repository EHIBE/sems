<?php

declare(strict_types=1);

namespace App\Features\Directory\Providers;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\Contracts\TeamList;
use App\Features\Directory\Contracts\VenueList;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Queries\EloquentCategoryList;
use App\Features\Directory\Models\Queries\EloquentTeamList;
use App\Features\Directory\Models\Queries\EloquentVenueList;
use App\Features\Directory\Models\Team;
use App\Features\Directory\Models\Venue;
use App\Features\Directory\Policies\CategoryPolicy;
use App\Features\Directory\Policies\TeamPolicy;
use App\Features\Directory\Policies\VenuePolicy;
use App\Features\Directory\Support\NoDirectoryFollowUp;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class DirectoryFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TeamList::class, EloquentTeamList::class);
        $this->app->bind(CategoryList::class, EloquentCategoryList::class);
        $this->app->bind(VenueList::class, EloquentVenueList::class);
        $this->app->bind(DirectoryChangeFollowUp::class, NoDirectoryFollowUp::class);
    }

    public function boot(): void
    {
        Gate::policy(Team::class, TeamPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Venue::class, VenuePolicy::class);
    }
}
