<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Categories\Tables;

use App\Features\Directory\Models\Category;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Organizer\Resources\Categories\CategoryResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class CategoryTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(Category::getTableSchema())
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort')->orderBy('name'))
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedTag)
            ->emptyStateHeading('No categories yet')
            ->emptyStateDescription('Add the event categories, for example sports or socio-cultural, to group events.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New category')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => CategoryResource::getUrl('create'))
                    ->visible(fn (): bool => CategoryResource::canCreate()),
            ])
            ->recordActions([
                RowActionGroup::make([
                    EditAction::make(),
                    CategoryResource::makeDeleteAction(),
                ]),
            ]);
    }
}
