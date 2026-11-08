<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Components\Panel\StaffPanel;

final class CoaPanelProvider extends FeaturePanelProvider
{
    protected function staffPanel(): StaffPanel
    {
        return StaffPanel::Coa;
    }
}
