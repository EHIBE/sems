<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Teams\Schemas;

use App\Features\Directory\Models\Team;
use Filament\Schemas\Schema;

final class TeamForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(Team::getForm());
    }
}
