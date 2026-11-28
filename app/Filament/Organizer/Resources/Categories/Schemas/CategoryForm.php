<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Categories\Schemas;

use App\Features\Directory\Models\Category;
use Filament\Schemas\Schema;

final class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(Category::getForm());
    }
}
