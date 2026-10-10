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

    protected function accentColor(): string
    {
        return '#FFC000';
    }
}
