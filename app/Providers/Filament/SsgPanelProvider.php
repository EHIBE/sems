<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Features\Editions\Filament\Ssg\Livewire\EditionSwitcher;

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

    protected function topbarComponent(): string
    {
        return EditionSwitcher::class;
    }

    protected function accent(): PanelAccent
    {
        return new PanelAccent('#FFC000', '#8A5A0B', '#FFC000', 'SSG operations', 'ssg.png');
    }
}
