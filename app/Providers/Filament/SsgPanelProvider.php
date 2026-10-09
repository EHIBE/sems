<?php

declare(strict_types=1);

namespace App\Providers\Filament;

final class SsgPanelProvider extends FeaturePanelProvider
{
    protected function panelId(): string
    {
        return 'ssg';
    }

    protected function panelLabel(): string
    {
        return 'SSG';
    }

    protected function accentColor(): string
    {
        return '#348BCD';
    }
}
