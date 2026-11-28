<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\Schemas;

use App\Features\Events\Models\Event;
use Filament\Schemas\Schema;

final class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(Event::getForm());
    }
}
