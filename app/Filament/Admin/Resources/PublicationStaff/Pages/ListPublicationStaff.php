<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PublicationStaff\Pages;

use App\Filament\Admin\Resources\PublicationStaff\PublicationStaffReadOnlyResource;
use Filament\Resources\Pages\ListRecords;

final class ListPublicationStaff extends ListRecords
{
    protected static string $resource = PublicationStaffReadOnlyResource::class;
}
