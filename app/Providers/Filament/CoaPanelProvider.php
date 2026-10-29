<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Shared\Filament\StaffPanel;

final class CoaPanelProvider extends FeaturePanelProvider
{
    protected function staffPanel(): StaffPanel
    {
        return StaffPanel::Coa;
    }
}
