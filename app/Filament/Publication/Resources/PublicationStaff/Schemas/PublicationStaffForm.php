<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\PublicationStaff\Schemas;

use App\Features\Coverage\Models\PublicationStaff;
use Filament\Schemas\Schema;

final class PublicationStaffForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(PublicationStaff::getForm());
    }
}
