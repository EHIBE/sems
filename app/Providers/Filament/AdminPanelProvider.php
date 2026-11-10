<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Admin\Livewire\EditionSwitcher;
use App\Filament\Components\Panel\StaffPanel;

final class AdminPanelProvider extends FeaturePanelProvider
{
    protected function staffPanel(): StaffPanel
    {
        return StaffPanel::Admin;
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
