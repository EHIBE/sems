<?php

declare(strict_types=1);

namespace App\Filament\Components\Infolists;

use App\Features\Events\Models\Event;
use Filament\Schemas\Schema;

final class EventDetailInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(Event::getInfolist());
    }
}
