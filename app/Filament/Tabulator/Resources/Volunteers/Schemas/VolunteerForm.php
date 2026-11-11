<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Volunteers\Schemas;

use App\Features\Accounts\Models\User;
use Filament\Schemas\Schema;

final class VolunteerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(User::getVolunteerForm());
    }
}
