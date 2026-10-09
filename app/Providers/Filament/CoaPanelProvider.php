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

    protected function accentColor(): string
    {
        return '#243E64';
    }
}
