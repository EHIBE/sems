<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\HelpDesk\Pages;

use App\Filament\Admin\Resources\HelpDesk\HelpTicketResource;
use App\Filament\Components\Pages\ListHelpTicketsBase;

final class ListHelpTickets extends ListHelpTicketsBase
{
    protected static string $resource = HelpTicketResource::class;
}
