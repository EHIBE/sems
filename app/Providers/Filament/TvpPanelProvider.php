<?php

declare(strict_types=1);

namespace App\Providers\Filament;

final class TvpPanelProvider extends FeaturePanelProvider
{
    protected function panelId(): string
    {
        return 'tvp';
    }

    protected function panelLabel(): string
    {
        return 'TVP';
    }

    protected function accentColor(): string
    {
        return '#63041C';
    }
}
