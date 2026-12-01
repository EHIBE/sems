<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Slides\Tables;

use App\Features\PublicRanking\Actions\SetSlideActiveAction;
use App\Features\PublicRanking\Models\Slide;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Organizer\Resources\Slides\SlideResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

final class SlideTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([...Slide::getTableSchema(), self::activeToggle()])
            ->defaultSort('position')
            ->reorderable('position')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedTv)
            ->emptyStateHeading('No slides')
            ->emptyStateDescription('The venue TV shows the standings until a slide is added.')
            ->recordActions([
                RowActionGroup::make([
                    EditAction::make(),
                    SlideResource::makeDeleteAction(),
                ]),
            ]);
    }

    private static function activeToggle(): ToggleColumn
    {
        return ToggleColumn::make('is_active')
            ->label('On')
            ->disabled(fn (Slide $record): bool => ! $record->kind->canBeTurnedOff())
            ->tooltip(fn (Slide $record): ?string => $record->kind->canBeTurnedOff() ? null : 'The standings slide always stays on.')
            ->updateStateUsing(function (Slide $record, bool $state, SetSlideActiveAction $setActive): bool {
                try {
                    $setActive->execute(PanelActor::current(), $record->id, $state);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return $record->is_active;
                }

                return $state;
            });
    }
}
