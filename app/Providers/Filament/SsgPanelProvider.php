<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Components\Panel\StaffPanel;
use App\Filament\Ssg\Livewire\EditionSwitcher;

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
