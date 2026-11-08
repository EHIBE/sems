<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Events\Pages;

use App\Filament\Tabulator\Resources\Events\EventReadOnlyResource;
use Filament\Resources\Pages\ListRecords;

final class ListEvents extends ListRecords
{
    protected static string $resource = EventReadOnlyResource::class;
}
