<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Components\Panel\StaffPanel;
use App\Filament\Organizer\Livewire\EditionSwitcher;

final class OrganizerPanelProvider extends FeaturePanelProvider
{
    protected function staffPanel(): StaffPanel
    {
        return StaffPanel::Organizer;
    }

    protected function topbarComponent(): string
    {
        return EditionSwitcher::class;
    }
}
