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
use App\Shared\Filament\PanelNavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

final class DepartmentResource extends Resource
{
    private const string HEX_COLOR_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    protected static ?string $model = Department::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Directory;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identity')
                ->description('How the department is named on score sheets, rankings and reports.')
                ->icon(Heroicon::OutlinedIdentification)
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Code')
                        ->placeholder('CEAT')
                        ->helperText('A short unique code, shown on badges and rankings.')
                        ->prefixIcon(Heroicon::OutlinedHashtag)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('name')
                        ->label('Name')
                        ->placeholder('College of Engineering, Architecture and Technology')
                        ->prefixIcon(Heroicon::OutlinedBuildingOffice2)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('team_name')
                        ->label('Team name')
                        ->placeholder('CEAT Warriors')
                        ->helperText('The name the department competes under.')
                        ->prefixIcon(Heroicon::OutlinedUserGroup)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->columnSpanFull(),
                ]),
            Section::make('Colours')
                ->description('The three colours that represent the department. Pick a text colour that stays readable on the fill.')
                ->icon(Heroicon::OutlinedSwatch)
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    ColorPicker::make('color_fill')
                        ->label('Fill colour')
                        ->helperText('The main colour of the badge.')
                        ->required()
                        ->live()
                        ->regex(self::HEX_COLOR_PATTERN),
                    ColorPicker::make('color_text')
                        ->label('Text colour on the fill')
                        ->helperText('Used for the code written on the fill.')
                        ->required()
                        ->live()
                        ->regex(self::HEX_COLOR_PATTERN),
                    ColorPicker::make('color_outline')
                        ->label('Outline colour')
                        ->helperText('Leave empty when the fill needs no outline. White and yellow fills need one.')
                        ->live()
                        ->regex(self::HEX_COLOR_PATTERN),
                    Html::make(fn (Get $get): HtmlString => self::swatch($get('code'), $get('color_fill'), $get('color_text'), $get('color_outline')))
                        ->columnSpanFull(),
                ]),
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
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->description(fn (Department $record): string => 'Team: '.$record->team_name)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('team_name')
                    ->label('Team')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ColorColumn::make('color_text')
                    ->label('Text colour')
                    ->tooltip(fn (Department $record): string => $record->color_text)
                    ->toggleable(),
                ColorColumn::make('color_outline')
                    ->label('Outline')
                    ->placeholder('None')
                    ->tooltip(fn (Department $record): ?string => $record->color_outline)
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('d M Y, h:i A', 'Asia/Manila')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('code')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedBuildingOffice2)
            ->emptyStateHeading('No departments yet')
            ->emptyStateDescription('Add the departments that compete in the intramurals. Every result and ranking refers to them.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New department')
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

    private static function swatch(mixed $code, mixed $fill, mixed $text, mixed $outline): HtmlString
    {
        if (! self::isHex($fill) || ! self::isHex($text)) {
            return new HtmlString('');
        }

        $label = is_string($code) && trim($code) !== '' ? mb_substr(trim($code), 0, 12) : 'CODE';
        $border = self::isHex($outline) ? $outline : $fill;

        return new HtmlString(sprintf(
            '<span style="display:inline-block;padding:0.25rem 0.75rem;border-radius:9999px;font-weight:600;background:%s;color:%s;border:2px solid %s">%s</span>',
            e($fill),
            e($text),
            e($border),
            e($label),
        ));
    }

    /**
     * @phpstan-assert-if-true string $value
     */
    private static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match(self::HEX_COLOR_PATTERN, $value) === 1;
    }
}
