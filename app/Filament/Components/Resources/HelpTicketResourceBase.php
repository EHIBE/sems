<?php

declare(strict_types=1);

namespace App\Filament\Components\Resources;

use App\Features\Settings\Actions\CloseHelpTicketAction;
use App\Features\Settings\Actions\ReplyToHelpTicketAction;
use App\Features\Settings\Enums\TicketStatus;
use App\Features\Settings\Models\HelpTicket;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * @extends \Filament\Resources\Resource<HelpTicket>
 */
abstract class HelpTicketResourceBase extends Resource
{
    protected static ?string $model = HelpTicket::class;

    protected static ?string $slug = 'help-desk';

    protected static ?string $modelLabel = 'help ticket';

    protected static ?string $navigationLabel = 'Help desk';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::System;

    protected static ?int $navigationSort = 75;

    protected static bool $isGloballySearchable = false;

    /**
     * @return Builder<HelpTicket>
     */
    public static function getEloquentQuery(): Builder
    {
        return HelpTicket::withReplierNameQuery(HelpTicket::visibleToQuery(parent::getEloquentQuery(), PanelActor::current()));
    }

    public static function table(Table $table): Table
    {
        $isAdmin = PanelActor::current()->hasRole(Role::Admin);

        return $table
            ->columns(HelpTicket::getTableSchema($isAdmin))
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(TicketStatus::cases())->mapWithKeys(static fn (TicketStatus $status): array => [$status->value => $status->label()])->all()),
            ])
            ->emptyStateIcon(Heroicon::OutlinedLifebuoy)
            ->emptyStateHeading($isAdmin ? 'No help tickets' : 'No tickets yet')
            ->emptyStateDescription($isAdmin ? 'Questions from staff appear here.' : 'Choose Need help? to ask the administrators a question.')
            ->recordActions(RowActionGroup::wrap([self::makeReplyAction(), self::makeCloseAction()]));
    }

    public static function makeReplyAction(): Action
    {
        return Action::make('reply')
            ->label('Reply')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->visible(fn (HelpTicket $record): bool => $record->status !== TicketStatus::Closed && Gate::allows('reply', HelpTicket::class))
            ->fillForm(fn (HelpTicket $record): array => ['reply' => $record->reply])
            ->schema(HelpTicket::getReplyForm())
            ->action(function (HelpTicket $record, array $data, ReplyToHelpTicketAction $reply): void {
                try {
                    $reply->execute(PanelActor::current(), $record->id, is_string($data['reply'] ?? null) ? $data['reply'] : '');
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return;
                }

                Notification::make()->success()->title('Reply sent')->send();
            });
    }

    public static function makeCloseAction(): Action
    {
        return Action::make('close')
            ->label('Close ticket')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->requiresConfirmation()
            ->visible(fn (HelpTicket $record): bool => $record->status !== TicketStatus::Closed && Gate::allows('close', HelpTicket::class))
            ->action(function (HelpTicket $record, CloseHelpTicketAction $close): void {
                try {
                    $close->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return;
                }

                Notification::make()->success()->title('Ticket closed')->send();
            });
    }
}
