<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Components\Panel\StaffPanel;
use App\Filament\Jpg\Livewire\EditionSwitcher;

final class JpgPanelProvider extends FeaturePanelProvider
{
    protected function staffPanel(): StaffPanel
    {
        return StaffPanel::Jpg;
    }

    protected function topbarComponent(): string
    {
        return EditionSwitcher::class;
    }

    protected function isDefaultPanel(): bool
    {
        return true;
    }
}
