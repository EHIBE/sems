<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Documents;

use App\Filament\Admin\Resources\Documents\Pages\ListDocuments;
use App\Filament\Components\Resources\DocumentResourceBase;
use Filament\Resources\Pages\PageRegistration;

final class DocumentResource extends DocumentResourceBase
{
    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListDocuments::route('/'),
        ];
    }
}
