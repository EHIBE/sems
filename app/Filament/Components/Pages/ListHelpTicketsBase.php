<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Settings\Actions\OpenHelpTicketAction;
use App\Features\Settings\DTOs\OpenHelpTicketData;
use App\Features\Settings\Models\HelpTicket;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;

abstract class ListHelpTicketsBase extends ListRecords
{
    public function getSubheading(): string|Htmlable|null
    {
        return 'Ask the administrators for help. You see only your own tickets and their replies.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('openTicket')
                ->label('Need help?')
                ->icon(Heroicon::OutlinedLifebuoy)
                ->visible(fn (): bool => Gate::allows('create', HelpTicket::class))
                ->schema(HelpTicket::getForm())
                ->action(function (array $data, OpenHelpTicketAction $open): void {
                    try {
                        $open->execute(PanelActor::current(), new OpenHelpTicketData(
                            is_string($data['subject'] ?? null) ? $data['subject'] : '',
                            is_string($data['message'] ?? null) ? $data['message'] : '',
                        ));
                    } catch (ProblemException $problemException) {
                        ProblemNotification::make($problemException)->send();

                        return;
                    }

                    Notification::make()->success()->title('Your ticket was sent')->send();
                }),
        ];
    }
}
