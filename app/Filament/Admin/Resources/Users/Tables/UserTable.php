<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Features\Accounts\Models\User;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Components\Actions\DeactivateAccountTableAction;
use App\Filament\Components\Actions\ReactivateAccountTableAction;
use App\Filament\Components\Actions\ResetPasswordTableAction;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Actions\ViewAsTableAction;
use App\Shared\Settings\BrandingLabel;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

final class UserTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(User::getTableSchema())
            ->filters(User::getFilters())
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading('No staff accounts yet')
            ->emptyStateDescription('Create the first staff account to give an '.BrandingLabel::organizer().', '.BrandingLabel::tabulator().' or '.BrandingLabel::publication().' member access to their panel.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New staff account')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => UserResource::getUrl('create'))
                    ->visible(fn (): bool => UserResource::canCreate()),
            ])
            ->recordActions([
                RowActionGroup::make([
                    EditAction::make(),
                    ViewAsTableAction::make(),
                    ReactivateAccountTableAction::make(),
                    ResetPasswordTableAction::make(),
                    ResetPasswordTableAction::showCredential(),
                    DeactivateAccountTableAction::make(),
                ]),
            ]);
    }
}
