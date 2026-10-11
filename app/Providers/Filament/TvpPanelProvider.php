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

    protected function accent(): PanelAccent
    {
        return new PanelAccent('#63041C', '#63041C', '#E0708A', 'TVP display desk', 'tvp.png');
    }
}
