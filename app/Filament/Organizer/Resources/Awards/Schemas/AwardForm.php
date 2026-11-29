<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Awards\Schemas;

use App\Features\Standings\Models\Award;
use Filament\Schemas\Schema;

final class AwardForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(Award::getForm());
    }
}
