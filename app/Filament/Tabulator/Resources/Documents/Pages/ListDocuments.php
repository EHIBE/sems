<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Documents\Pages;

use App\Filament\Components\Pages\ListDocumentsBase;
use App\Filament\Tabulator\Resources\Documents\DocumentResource;

final class ListDocuments extends ListDocumentsBase
{
    protected static string $resource = DocumentResource::class;
}
