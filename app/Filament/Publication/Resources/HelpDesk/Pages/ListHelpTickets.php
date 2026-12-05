<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\HelpDesk\Pages;

use App\Filament\Components\Pages\ListHelpTicketsBase;
use App\Filament\Publication\Resources\HelpDesk\HelpTicketResource;

final class ListHelpTickets extends ListHelpTicketsBase
{
    protected static string $resource = HelpTicketResource::class;
}
