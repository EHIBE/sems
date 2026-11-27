<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Providers;

use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\PublicRanking\Actions\SaveSlideAction;
use App\Features\PublicRanking\Console\ReleaseDueCommand;
use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\PublicRanking\Models\Slide;
use App\Features\PublicRanking\Policies\PublishedSnapshotPolicy;
use App\Features\PublicRanking\Policies\SlidePolicy;
use App\Features\PublicRanking\Support\PublicSnapshotSettings;
use App\Features\PublicRanking\Support\RefreshAfterDirectoryChange;
use App\Features\PublicRanking\Support\SnapshotFile;
use App\Features\PublicRanking\Support\SnapshotJson;
use App\Shared\Http\ApiRouteGroup;
use App\Shared\Http\RateLimiters;
use App\Shared\Media\PhotoStore;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class PublicRankingFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PublicSnapshotSettings::class, $this->settings(...));

        $this->app->bind(
            SnapshotFile::class,
            static fn (Application $app): SnapshotFile => new SnapshotFile(
                $app->make(PublicSnapshotSettings::class),
                $app->make(SnapshotJson::class),
            ),
        );

        $this->app->bind(DirectoryChangeFollowUp::class, RefreshAfterDirectoryChange::class);

        $this->app->when(SaveSlideAction::class)
            ->needs(PhotoStore::class)
            ->give(static fn (Application $app): PhotoStore => new PhotoStore($app->make(Filesystems::class), SlideData::DISK, PhotoStore::LOGO_TYPES));
    }

    public function boot(Gate $gate): void
    {
        $gate->policy(PublishedSnapshot::class, PublishedSnapshotPolicy::class);
        $gate->policy(Slide::class, SlidePolicy::class);

        ApiRouteGroup::register(__DIR__.'/../Api/routes.php', ['throttle:'.RateLimiters::API_READ]);

        $this->loadRoutesFrom(__DIR__.'/../Api/public-routes.php');

        $this->commands([ReleaseDueCommand::class]);
    }

    private function settings(Application $app): PublicSnapshotSettings
    {
        $config = $app->make(Repository::class);

        $path = $config->get('sems.public_snapshot.path');
        $recentLimit = $config->get('sems.public_snapshot.recent_limit');
        $noteHours = $config->get('sems.public_snapshot.correction_note_hours');
        $timezone = $config->get('sems.display_timezone');

        return new PublicSnapshotSettings(
            path: is_string($path) && $path !== '' ? $path : $app->storagePath('app/board/standings.json'),
            recentLimit: is_int($recentLimit) && $recentLimit > 0 ? $recentLimit : PublicSnapshotSettings::DEFAULT_RECENT_LIMIT,
            correctionNoteHours: is_int($noteHours) && $noteHours > 0 ? $noteHours : PublicSnapshotSettings::DEFAULT_NOTE_HOURS,
            timezone: is_string($timezone) && $timezone !== '' ? $timezone : PublicSnapshotSettings::DEFAULT_TIMEZONE,
        );
    }
}
