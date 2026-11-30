<?php

declare(strict_types=1);

namespace App\Providers;

use App\Filament\Components\Auth\SemsLogoutController;
use App\Filament\Components\Queries\CurrentEditionEvents;
use App\Filament\Components\Queries\JudgedEventNames;
use App\Filament\Components\Queries\ResultListingContext;
use App\Filament\Components\Queries\RoundMatchups;
use App\Shared\Http\RateLimiters;
use App\Shared\Media\PhotoStore;
use App\Shared\Support\Clock;
use App\Shared\Support\SystemClock;
use Carbon\CarbonImmutable;
use Filament\Auth\Http\Controllers\LogoutController;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Clock::class, SystemClock::class);
        $this->app->scoped(CurrentEditionEvents::class);
        $this->app->scoped(JudgedEventNames::class);
        $this->app->scoped(RoundMatchups::class);
        $this->app->scoped(ResultListingContext::class);
        $this->app->bind(LogoutController::class, SemsLogoutController::class);

        $this->app->bind(PhotoStore::class, function (Application $app): PhotoStore {
            $disk = config('sems.photos.disk');

            return new PhotoStore($app->make(Filesystems::class), is_string($disk) ? $disk : 'local');
        });
    }

    public function boot(): void
    {
        $this->configureDefaults();

        $this->app->make(RateLimiters::class)->register();
    }

    private function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Model::shouldBeStrict(! app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );

        $this->forceHttpsWhenAppUrlIsSecure();
    }

    private function forceHttpsWhenAppUrlIsSecure(): void
    {
        $appUrl = config('app.url');

        if (is_string($appUrl) && str_starts_with($appUrl, 'https://')) {
            URL::forceScheme('https');
        }
    }
}
