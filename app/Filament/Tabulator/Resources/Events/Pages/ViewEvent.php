<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Events\Pages;

use App\Filament\Tabulator\Resources\Events\EventReadOnlyResource;
use Filament\Resources\Pages\ViewRecord;

final class ViewEvent extends ViewRecord
{
    protected static string $resource = EventReadOnlyResource::class;
}
