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

    protected function accentColor(): string
    {
        return '#6E0201';
    }

    protected function isDefaultPanel(): bool
    {
        return true;
    }
}
