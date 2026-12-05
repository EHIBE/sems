<?php

declare(strict_types=1);

namespace App\Features\Settings\Providers;

use App\Features\Settings\Actions\UploadSettingImageAction;
use App\Features\Settings\Models\Document;
use App\Features\Settings\Models\HelpTicket;
use App\Features\Settings\Models\Queries\DatabaseSettingsReader;
use App\Features\Settings\Models\Setting;
use App\Features\Settings\Policies\DocumentPolicy;
use App\Features\Settings\Policies\HelpTicketPolicy;
use App\Features\Settings\Policies\SettingPolicy;
use App\Shared\Http\ApiRouteGroup;
use App\Shared\Http\Middleware\EnsureUsableStaffAccount;
use App\Shared\Http\RateLimiters;
use App\Shared\Media\PhotoStore;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingsReader;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class SettingsFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(DatabaseSettingsReader::class);
        $this->app->bind(
            SettingsReader::class,
            static fn (Application $app): DatabaseSettingsReader => $app->make(DatabaseSettingsReader::class),
        );
        $this->app->when(UploadSettingImageAction::class)
            ->needs(PhotoStore::class)
            ->give(static fn (Application $app): PhotoStore => new PhotoStore($app->make(Filesystems::class), Branding::DISK, PhotoStore::LOGO_TYPES));
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(Setting::class, SettingPolicy::class);
        $gate->policy(Document::class, DocumentPolicy::class);
        $gate->policy(HelpTicket::class, HelpTicketPolicy::class);

        Route::middleware(['web', 'auth', EnsureUsableStaffAccount::class])->group(__DIR__.'/../Api/staff-routes.php');

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php', ['throttle:'.RateLimiters::API_READ]);

        $this->loadRoutesFrom(__DIR__.'/../Api/public-routes.php');
    }
}
