<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Awards;

use App\Features\Standings\Actions\DeleteAwardAction;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Organizer\Resources\Awards\Pages\CreateAward;
use App\Filament\Organizer\Resources\Awards\Pages\EditAward;
use App\Filament\Organizer\Resources\Awards\Pages\ListAwards;
use App\Filament\Organizer\Resources\Awards\Schemas\AwardForm;
use App\Filament\Organizer\Resources\Awards\Tables\AwardTable;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<Award>
 */
final class AwardResource extends Resource
{
    protected static ?string $model = Award::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Awards';

    protected static ?string $modelLabel = 'award';

    /**
     * @return Builder<Award>
     */
    public static function getEloquentQuery(): Builder
    {
        return EditionScope::apply(parent::getEloquentQuery());
    }

    public static function form(Schema $schema): Schema
    {
        return AwardForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AwardTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListAwards::route('/'),
            'create' => CreateAward::route('/create'),
            'edit' => EditAward::route('/{record}/edit'),
        ];
    }

    public static function isLocked(Award $award): bool
    {
        return $award->isArchived() || $award->activeWinner instanceof AwardWinner;
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->hidden(fn (Award $record): bool => self::isLocked($record))
            ->modalDescription('An award that never had a winner is deleted. One that had a winner is archived, so its history stays.')
            ->successNotification(null)
            ->using(function (Award $record, DeleteAwardAction $deleteAward): bool {
                try {
                    $archived = $deleteAward->execute(PanelActor::current(), $record->edition_id, $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                Notification::make()->success()->title($archived ? 'Award archived' : 'Award deleted')->send();

                return true;
            });
    }
}
