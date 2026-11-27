<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Slides\Schemas;

use App\Features\PublicRanking\Models\Slide;
use Filament\Schemas\Schema;

final class SlideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(Slide::getForm());
    }
}
