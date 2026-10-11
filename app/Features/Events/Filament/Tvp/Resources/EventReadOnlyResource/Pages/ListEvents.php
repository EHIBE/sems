<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Tvp\Resources\EventReadOnlyResource\Pages;

use App\Features\Events\Filament\Tvp\Resources\EventReadOnlyResource;
use Filament\Resources\Pages\ListRecords;

final class ListEvents extends ListRecords
{
    protected static string $resource = EventReadOnlyResource::class;
}
