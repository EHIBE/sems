<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\Events\Pages;

use App\Filament\Publication\Resources\Events\EventReadOnlyResource;
use Filament\Resources\Pages\ListRecords;

final class ListEvents extends ListRecords
{
    protected static string $resource = EventReadOnlyResource::class;
}
