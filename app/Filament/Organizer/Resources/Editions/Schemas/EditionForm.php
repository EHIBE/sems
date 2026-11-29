<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Editions\Schemas;

use App\Features\Editions\Models\Edition;
use Filament\Schemas\Schema;

final class EditionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(Edition::getForm());
    }
}
