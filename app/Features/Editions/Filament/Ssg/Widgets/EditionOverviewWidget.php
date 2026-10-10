<?php

declare(strict_types=1);

namespace App\Features\Editions\Filament\Ssg\Widgets;

use App\Features\Editions\Filament\Ssg\Resources\EditionResource;
use App\Features\Editions\Filament\Support\Widgets\EditionOverviewWidget as BaseEditionOverviewWidget;

final class EditionOverviewWidget extends BaseEditionOverviewWidget
{
    protected function editionUrl(): ?string
    {
        return EditionResource::canAccess() ? EditionResource::getUrl('index') : null;
    }
}
