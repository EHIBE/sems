<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\HelpDesk\Pages;

use App\Filament\Components\Pages\ListHelpTicketsBase;
use App\Filament\Tabulator\Resources\HelpDesk\HelpTicketResource;

final class ListHelpTickets extends ListHelpTicketsBase
{
    protected static string $resource = HelpTicketResource::class;
}
