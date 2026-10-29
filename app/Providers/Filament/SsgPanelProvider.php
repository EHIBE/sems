<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Features\Editions\Filament\Ssg\Livewire\EditionSwitcher;
use App\Shared\Filament\StaffPanel;

final class SsgPanelProvider extends FeaturePanelProvider
{
    protected function staffPanel(): StaffPanel
    {
        return StaffPanel::Ssg;
    }

    protected function topbarComponent(): string
    {
        return EditionSwitcher::class;
    }
}
