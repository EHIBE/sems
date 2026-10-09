<?php

declare(strict_types=1);

namespace App\Providers\Filament;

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

    protected function accentColor(): string
    {
        return '#6E0201';
    }

    protected function isDefaultPanel(): bool
    {
        return true;
    }
}
