<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Documents\Pages;

use App\Filament\Admin\Resources\Documents\DocumentResource;
use App\Filament\Components\Pages\ListDocumentsBase;

final class ListDocuments extends ListDocumentsBase
{
    protected static string $resource = DocumentResource::class;
}
