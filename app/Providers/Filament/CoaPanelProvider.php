<?php

declare(strict_types=1);

namespace App\Providers\Filament;

final class CoaPanelProvider extends FeaturePanelProvider
{
    protected function panelId(): string
    {
        return 'coa';
    }

    protected function panelLabel(): string
    {
        return 'COA';
    }

    protected function accent(): PanelAccent
    {
        return new PanelAccent('#243E64', '#243E64', '#7FA6DB', 'COA verification', 'coa.jpg');
    }
}
