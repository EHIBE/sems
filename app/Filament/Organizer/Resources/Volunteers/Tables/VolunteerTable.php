<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Volunteers\Tables;

use App\Features\Accounts\Models\User;
use App\Filament\Components\Actions\DeactivateAccountTableAction;
use App\Filament\Components\Actions\ReactivateAccountTableAction;
use App\Filament\Components\Actions\ResetPasswordTableAction;
use App\Filament\Organizer\Resources\Volunteers\VolunteerResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

final class VolunteerTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(User::getVolunteerTableSchema())
            ->filters(User::getVolunteerFilters())
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading('No volunteer accounts yet')
            ->emptyStateDescription('Create a volunteer account so a department volunteer can sign in to the volunteer app and enter results.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New volunteer')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => VolunteerResource::getUrl('create'))
                    ->visible(fn (): bool => VolunteerResource::canCreate()),
            ])
            ->recordActions([
                EditAction::make(),
                DeactivateAccountTableAction::make(),
                ReactivateAccountTableAction::make(),
                ResetPasswordTableAction::make(),
            ]);
    }
}
