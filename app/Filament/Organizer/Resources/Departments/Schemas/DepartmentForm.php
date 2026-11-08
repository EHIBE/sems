<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Departments\Schemas;

use App\Features\Directory\Models\Department;
use Filament\Schemas\Schema;

final class DepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(Department::getForm());
    }
}
