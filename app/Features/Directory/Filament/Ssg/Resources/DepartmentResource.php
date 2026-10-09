<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources;

use App\Features\Directory\Actions\DeleteDepartmentAction;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\CreateDepartment;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\EditDepartment;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\ListDepartments;
use App\Features\Directory\Filament\Ssg\Support\PanelActor;
use App\Features\Directory\Filament\Ssg\Support\ProblemNotification;
use App\Features\Directory\Models\Department;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

final class DepartmentResource extends Resource
{
    private const string HEX_COLOR_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    protected static ?string $model = Department::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Directory';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label('Code')
                ->required()
                ->trim()
                ->maxLength(255)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label('Name')
                ->required()
                ->trim()
                ->maxLength(255),
            TextInput::make('team_name')
                ->label('Team name')
                ->required()
                ->trim()
                ->maxLength(255),
            ColorPicker::make('color_fill')
                ->label('Fill colour')
                ->required()
                ->regex(self::HEX_COLOR_PATTERN),
            ColorPicker::make('color_text')
                ->label('Text colour on the fill')
                ->required()
                ->regex(self::HEX_COLOR_PATTERN),
            ColorPicker::make('color_outline')
                ->label('Outline colour')
                ->helperText('Leave empty when the fill needs no outline. White and yellow fills need one.')
                ->regex(self::HEX_COLOR_PATTERN),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('color_fill')
                    ->label('Colour')
                    ->tooltip(fn (Department $record): string => $record->color_fill),
                TextColumn::make('code')
                    ->label('Code')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('team_name')
                    ->label('Team')
                    ->searchable()
                    ->sortable(),
                ColorColumn::make('color_text')
                    ->label('Text colour')
                    ->tooltip(fn (Department $record): string => $record->color_text)
                    ->toggleable(),
                ColorColumn::make('color_outline')
                    ->label('Outline')
                    ->placeholder('None')
                    ->tooltip(fn (Department $record): ?string => $record->color_outline)
                    ->toggleable(),
            ])
            ->defaultSort('code')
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
            'index' => ListDepartments::route('/'),
            'create' => CreateDepartment::route('/create'),
            'edit' => EditDepartment::route('/{record}/edit'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Department $record, DeleteDepartmentAction $deleteDepartment): bool {
                try {
                    $deleteDepartment->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                return true;
            });
    }
}
