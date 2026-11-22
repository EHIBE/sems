<?php

declare(strict_types=1);

namespace App\Features\Accounts\Providers;

use App\Features\Accounts\Console\CreateStaffUserCommand;
use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Accounts\Contracts\RecipientsForRole;
use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Accounts\Models\Queries\EloquentActorLookup;
use App\Features\Accounts\Models\Queries\EloquentRecipientsForRole;
use App\Features\Accounts\Models\Queries\EloquentVolunteerList;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Policies\UserPolicy;
use App\Features\Accounts\Support\PluginImpersonationContext;
use App\Shared\Authorization\ImpersonationContext;
use App\Shared\Http\ApiRouteGroup;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;

final class AccountsFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RecipientsForRole::class, EloquentRecipientsForRole::class);
        $this->app->bind(VolunteerList::class, EloquentVolunteerList::class);
        $this->app->bind(ActorLookup::class, EloquentActorLookup::class);
        $this->app->bind(ImpersonationContext::class, PluginImpersonationContext::class);
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(User::class, UserPolicy::class);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php');

        $this->commands([CreateStaffUserCommand::class]);
    }
}
