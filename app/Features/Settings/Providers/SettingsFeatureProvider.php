<?php

declare(strict_types=1);

namespace App\Features\Settings\Providers;

use App\Features\Settings\Models\Queries\DatabaseSettingsReader;
use App\Features\Settings\Models\Setting;
use App\Features\Settings\Policies\SettingPolicy;
use App\Shared\Http\ApiRouteGroup;
use App\Shared\Http\RateLimiters;
use App\Shared\Settings\SettingsReader;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Foundation\Application;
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
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(Setting::class, SettingPolicy::class);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php', ['throttle:'.RateLimiters::API_READ]);
    }
}
