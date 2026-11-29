<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\Events\Pages;

use App\Filament\Components\Pages\EventBracketPageBase;
use App\Filament\Publication\Resources\Events\EventReadOnlyResource;

final class ViewEventBracket extends EventBracketPageBase
{
    protected static string $resource = EventReadOnlyResource::class;
}
