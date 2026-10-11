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
use App\Shared\Filament\PanelNavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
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

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Directory;

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identity')
                ->description('The category name people see and the slug the system uses to refer to it.')
                ->icon(Heroicon::OutlinedTag)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Name')
                        ->placeholder('Socio-cultural')
                        ->prefixIcon(Heroicon::OutlinedTag)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->placeholder('socio-cultural')
                        ->prefixIcon(Heroicon::OutlinedLink)
                        ->helperText('Lowercase words joined by hyphens, for example socio-cultural.')
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->regex(self::SLUG_PATTERN)
                        ->unique(ignoreRecord: true)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Display')
                ->description('How the category is coloured and where it sits in lists.')
                ->icon(Heroicon::OutlinedSwatch)
                ->columns(2)
                ->schema([
                    TextInput::make('color_token')
                        ->label('Colour token')
                        ->placeholder('blue')
                        ->prefixIcon(Heroicon::OutlinedSwatch)
                        ->helperText('The colour name used for this category, for example blue.')
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('sort')
                        ->label('Sort order')
                        ->prefixIcon(Heroicon::OutlinedBars3BottomLeft)
                        ->helperText('Lower numbers come first. Ties are ordered by name.')
                        ->suffix('position')
                        ->required()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->default(0)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->description(fn (Category $record): string => $record->slug)
                    ->searchable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('color_token')
                    ->label('Colour token')
                    ->icon(Heroicon::OutlinedSwatch)
                    ->toggleable(),
                TextColumn::make('sort')
                    ->label('Sort order')
                    ->tooltip('Lower numbers come first'),
            ])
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
                    ->url(fn (): string => self::getUrl('create'))
                    ->visible(fn (): bool => self::canCreate()),
            ])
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
