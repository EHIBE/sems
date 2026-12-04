<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\HelpDesk;

use App\Filament\Components\Resources\HelpTicketResourceBase;
use App\Filament\Publication\Resources\HelpDesk\Pages\ListHelpTickets;
use Filament\Resources\Pages\PageRegistration;

final class HelpTicketResource extends HelpTicketResourceBase
{
    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListHelpTickets::route('/'),
        ];
    }
}
