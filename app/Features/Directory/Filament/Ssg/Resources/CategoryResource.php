<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources;

use App\Features\Directory\Actions\DeleteCategoryAction;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages\CreateCategory;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages\EditCategory;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages\ListCategories;
use App\Features\Directory\Filament\Ssg\Support\PanelActor;
use App\Features\Directory\Filament\Ssg\Support\ProblemNotification;
use App\Features\Directory\Models\Category;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class CategoryResource extends Resource
{
    private const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Directory';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Name')
                ->required()
                ->trim()
                ->maxLength(255),
            TextInput::make('slug')
                ->label('Slug')
                ->helperText('Lowercase words joined by hyphens, for example socio-cultural.')
                ->required()
                ->trim()
                ->maxLength(255)
                ->regex(self::SLUG_PATTERN)
                ->unique(ignoreRecord: true),
            TextInput::make('color_token')
                ->label('Colour token')
                ->helperText('The colour name used for this category, for example blue.')
                ->required()
                ->trim()
                ->maxLength(255),
            TextInput::make('sort')
                ->label('Sort order')
                ->required()
                ->integer()
                ->minValue(0)
                ->maxValue(65535)
                ->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable(),
                TextColumn::make('color_token')
                    ->label('Colour token')
                    ->badge(),
                TextColumn::make('sort')
                    ->label('Sort order'),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort')->orderBy('name'))
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->recordActions([
                EditAction::make(),
                self::makeDeleteAction(),
            ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Category $record, DeleteCategoryAction $deleteCategory): bool {
                try {
                    $deleteCategory->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                return true;
            });
    }
}
