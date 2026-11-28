<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Rounds\Schemas;

use App\Features\Scoring\Models\Round;
use Filament\Schemas\Schema;

final class RoundForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components(Round::getForm());
    }
}
