<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources;

use App\Features\Directory\Actions\DeleteVenueAction;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\CreateVenue;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\EditVenue;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\ListVenues;
use App\Features\Directory\Filament\Ssg\Support\PanelActor;
use App\Features\Directory\Filament\Ssg\Support\ProblemNotification;
use App\Features\Directory\Models\Venue;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Filament\PanelNavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

final class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Directory;

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Venue')
                ->description('A place where events are held. Events pick their venue from this list.')
                ->icon(Heroicon::OutlinedMapPin)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Name')
                        ->placeholder('University Gymnasium')
                        ->prefixIcon(Heroicon::OutlinedMapPin)
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->columnSpanFull(),
                    Textarea::make('notes')
                        ->label('Notes')
                        ->placeholder('Capacity, entrances, equipment on site')
                        ->helperText('Optional. Up to 2000 characters.')
                        ->trim()
                        ->rows(3)
                        ->maxLength(2000)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->description(fn (Venue $record): ?string => $record->notes === null || $record->notes === '' ? null : Str::limit($record->notes, 60))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('notes')
                    ->label('Notes')
                    ->limit(80)
                    ->tooltip(fn (Venue $record): ?string => $record->notes)
                    ->placeholder('None')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('d M Y, h:i A', 'Asia/Manila')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedMapPin)
            ->emptyStateHeading('No venues yet')
            ->emptyStateDescription('Add the places where events are held so events can be scheduled at them.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New venue')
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
            'index' => ListVenues::route('/'),
            'create' => CreateVenue::route('/create'),
            'edit' => EditVenue::route('/{record}/edit'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Venue $record, DeleteVenueAction $deleteVenue): bool {
                try {
                    $deleteVenue->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                return true;
            });
    }
}
