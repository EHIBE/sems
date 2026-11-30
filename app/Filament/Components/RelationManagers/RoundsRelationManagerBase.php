<?php

declare(strict_types=1);

namespace App\Filament\Components\RelationManagers;

use App\Features\Events\Models\Event;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundAccess;
use App\Shared\Authorization\Actor;
use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class RoundsRelationManagerBase extends RelationManager
{
    protected static string $relationship = 'rounds';

    protected static ?string $title = 'Rounds';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = Filament::auth()->user();

        return $ownerRecord instanceof Event
            && ! $ownerRecord->is_pageant
            && $user instanceof Actor
            && resolve(RoundAccess::class)->canRead($user->toActorData());
    }

    protected function makeTable(): Table
    {
        return Table::make($this)
            ->heading(static::$title)
            ->query(fn (): Builder => Round::query()->where('event_id', $this->ownerEventId()));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns(Round::getTableSchema())
            ->recordActions([Round::getViewAction()])
            ->defaultSort('sequence')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateHeading('No rounds yet')
            ->emptyStateDescription('Rounds split an event into heats, stages or bracket matches, each with its own result.')
            ->emptyStateIcon(Heroicon::OutlinedQueueList);
    }

    protected function ownerEventId(): int
    {
        $owner = $this->getOwnerRecord();

        if (! $owner instanceof Event) {
            abort(404);
        }

        return $owner->id;
    }
}
