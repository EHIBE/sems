<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Widgets;

use App\Filament\Components\Widgets\EditionOverviewWidget as BaseEditionOverviewWidget;
use App\Filament\Organizer\Resources\Editions\EditionResource;

final class EditionOverviewWidget extends BaseEditionOverviewWidget
{
    protected function editionUrl(): ?string
    {
        return EditionResource::canAccess() ? EditionResource::getUrl('index') : null;
    }
}
