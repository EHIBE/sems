<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\Pages;

use App\Filament\Components\Pages\EventBracketPageBase;
use App\Filament\Organizer\Resources\Events\EventResource;

final class ViewEventBracket extends EventBracketPageBase
{
    protected static string $resource = EventResource::class;
}
