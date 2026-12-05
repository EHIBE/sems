<?php

declare(strict_types=1);

namespace App\Features\Accounts\Providers;

use App\Features\Accounts\Console\CreateStaffUserCommand;
use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\Contracts\RecipientEmails;
use App\Features\Accounts\Contracts\RecipientsForRole;
use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Accounts\Models\Queries\EloquentActorLookup;
use App\Features\Accounts\Models\Queries\EloquentRecipientEmails;
use App\Features\Accounts\Models\Queries\EloquentRecipientsForRole;
use App\Features\Accounts\Models\Queries\EloquentVolunteerList;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Policies\UserPolicy;
use App\Features\Accounts\Support\EncryptedCredentialVault;
use App\Features\Accounts\Support\ImpersonationSession;
use App\Features\Accounts\Support\PluginImpersonationContext;
use App\Shared\Authorization\ImpersonationContext;
use App\Shared\Http\ApiRouteGroup;
use Illuminate\Auth\Events\CurrentDeviceLogout;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

final class AccountsFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RecipientsForRole::class, EloquentRecipientsForRole::class);
        $this->app->bind(RecipientEmails::class, EloquentRecipientEmails::class);
        $this->app->bind(VolunteerList::class, EloquentVolunteerList::class);
        $this->app->bind(ActorLookup::class, EloquentActorLookup::class);
        $this->app->bind(ImpersonationContext::class, PluginImpersonationContext::class);
        $this->app->bind(CredentialVault::class, EncryptedCredentialVault::class);
    }

    public function boot(Gate $gate, Dispatcher $events): void
    {
        $gate->policy(User::class, UserPolicy::class);

        $events->listen(EnterImpersonation::class, [ImpersonationSession::class, 'entered']);
        $events->listen(LeaveImpersonation::class, [ImpersonationSession::class, 'left']);
        $events->listen(CurrentDeviceLogout::class, [ImpersonationSession::class, 'signedOut']);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php');

        $this->commands([CreateStaffUserCommand::class]);
    }
}
