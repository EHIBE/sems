<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Features\Editions\Filament\Jpg\Livewire\EditionSwitcher;

final class JpgPanelProvider extends FeaturePanelProvider
{
    protected function panelId(): string
    {
        return 'jpg';
    }

    protected function panelLabel(): string
    {
        return 'JPG';
    }

    protected function topbarComponent(): string
    {
        return EditionSwitcher::class;
    }

    protected function accent(): PanelAccent
    {
        return new PanelAccent('#6E0201', '#6E0201', '#E05A5A', 'JPG administration', 'jpg.png');
    }

    protected function isDefaultPanel(): bool
    {
        return true;
    }
}
