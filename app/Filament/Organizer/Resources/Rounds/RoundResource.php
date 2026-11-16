<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Rounds;

use App\Features\Scoring\Actions\DeleteRoundAction;
use App\Features\Scoring\Models\Round;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\CurrentEditionEvents;
use App\Filament\Organizer\Resources\Rounds\Pages\CreateRound;
use App\Filament\Organizer\Resources\Rounds\Pages\EditRound;
use App\Filament\Organizer\Resources\Rounds\Pages\ListRounds;
use App\Filament\Organizer\Resources\Rounds\Schemas\RoundForm;
use App\Filament\Organizer\Resources\Rounds\Tables\RoundTable;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<Round>
 */
final class RoundResource extends Resource
{
    protected static ?string $model = Round::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Events;

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<Round>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('event_id', app(CurrentEditionEvents::class)->ids());
    }

    public static function form(Schema $schema): Schema
    {
        return RoundForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RoundTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListRounds::route('/'),
            'create' => CreateRound::route('/create'),
            'edit' => EditRound::route('/{record}/edit'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Round $record, DeleteRoundAction $deleteRound): bool {
                try {
                    $deleteRound->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                return true;
            });
    }
}
