<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Venues\Schemas;

use App\Features\Directory\Models\Venue;
use Filament\Schemas\Schema;

final class VenueForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(Venue::getForm());
    }
}
