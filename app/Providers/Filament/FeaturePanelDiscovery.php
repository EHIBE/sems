<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Panel;

final class FeaturePanelDiscovery
{
    public static function register(
        Panel $panel,
        string $panelName,
        ?string $featuresPath = null,
        string $featuresNamespace = 'App\\Features',
    ): Panel {
        $directory = self::normalise(($featuresPath ?? app_path('Features')).'/*/Filament/'.$panelName);
        $namespace = $featuresNamespace.'\\*\\Filament\\'.$panelName;

        if (self::exists($directory.DIRECTORY_SEPARATOR.'Resources')) {
            $panel->discoverResources(in: $directory.DIRECTORY_SEPARATOR.'Resources', for: $namespace.'\\Resources');
        }

        if (self::exists($directory.DIRECTORY_SEPARATOR.'Pages')) {
            $panel->discoverPages(in: $directory.DIRECTORY_SEPARATOR.'Pages', for: $namespace.'\\Pages');
        }

        if (self::exists($directory.DIRECTORY_SEPARATOR.'Widgets')) {
            $panel->discoverWidgets(in: $directory.DIRECTORY_SEPARATOR.'Widgets', for: $namespace.'\\Widgets');
        }

        if (self::exists($directory.DIRECTORY_SEPARATOR.'Livewire')) {
            $panel->discoverLivewireComponents(in: $directory.DIRECTORY_SEPARATOR.'Livewire', for: $namespace.'\\Livewire');
        }

        return $panel;
    }

    private static function normalise(string $path): string
    {
        return str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    }

    private static function exists(string $pattern): bool
    {
        $matches = glob($pattern, GLOB_ONLYDIR);

        return $matches !== false && $matches !== [];
    }
}
