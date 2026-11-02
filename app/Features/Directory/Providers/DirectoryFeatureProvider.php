<?php

declare(strict_types=1);

namespace App\Features\Directory\Providers;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\Contracts\DepartmentList;
use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\Contracts\VenueList;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Department;
use App\Features\Directory\Models\Queries\EloquentCategoryList;
use App\Features\Directory\Models\Queries\EloquentDepartmentList;
use App\Features\Directory\Models\Queries\EloquentVenueList;
use App\Features\Directory\Models\Venue;
use App\Features\Directory\Policies\CategoryPolicy;
use App\Features\Directory\Policies\DepartmentPolicy;
use App\Features\Directory\Policies\VenuePolicy;
use App\Features\Directory\Support\NoDirectoryFollowUp;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class DirectoryFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DepartmentList::class, EloquentDepartmentList::class);
        $this->app->bind(CategoryList::class, EloquentCategoryList::class);
        $this->app->bind(VenueList::class, EloquentVenueList::class);
        $this->app->bind(DirectoryChangeFollowUp::class, NoDirectoryFollowUp::class);
    }

    public function boot(): void
    {
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Venue::class, VenuePolicy::class);
    }
}
