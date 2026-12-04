<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Features\Accounts\Models\User;
use App\Filament\Components\Actions\ResetPasswordTableAction;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Infolists\CredentialModal;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;
use App\Shared\Settings\BrandingLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class VolunteerPasswordsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Accounts;

    protected static ?string $navigationLabel = 'Volunteer passwords';

    protected static ?string $title = 'Volunteer passwords';

    protected static ?string $slug = 'volunteer-passwords';

    protected static ?int $navigationSort = 20;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAnyVolunteer', User::class);
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(User::query()->where('role', Role::Volunteer))
            ->columns(User::getVolunteerTableSchema())
            ->filters(User::getVolunteerFilters())
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->recordActions([
                RowActionGroup::make([
                    ResetPasswordTableAction::make(),
                    ResetPasswordTableAction::showCredential(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedKey)
            ->emptyStateHeading('No volunteer accounts yet')
            ->emptyStateDescription(BrandingLabel::tabulator().' creates volunteer accounts. Each one appears here so its password can be reset.');
    }

    public function credentialModalAction(): Action
    {
        return CredentialModal::action();
    }
}
