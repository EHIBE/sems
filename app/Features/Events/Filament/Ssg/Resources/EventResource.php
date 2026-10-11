<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Ssg\Resources;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Events\Actions\DeleteEventAction;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\CreateEvent;
use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\EditEvent;
use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\ListEvents;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\EntriesRelationManager;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\PointsTableRelationManager;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\SessionsRelationManager;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\VolunteerAssignmentsRelationManager;
use App\Features\Events\Filament\Support\ActionFeedback;
use App\Features\Events\Filament\Support\EditionScope;
use App\Features\Events\Filament\Support\EventLabels;
use App\Features\Events\Filament\Support\PanelActor;
use App\Features\Events\Models\Event;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Filament\PanelNavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\RelationManagers\RelationManagerConfiguration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<Event>
 */
final class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Events;

    protected static ?string $navigationLabel = 'Events';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<Event>
     */
    public static function getEloquentQuery(): Builder
    {
        return EditionScope::apply(parent::getEloquentQuery());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identity')
                ->columnSpanFull()
                ->description('What the event is called and which category it belongs to.')
                ->icon(Heroicon::OutlinedTag)
                ->columns(2)
                ->schema([
                    Select::make('category_id')
                        ->label('Category')
                        ->options(fn (CategoryList $categories): array => self::categoryOptions($categories))
                        ->required()
                        ->searchable()
                        ->native(false)
                        ->prefixIcon(Heroicon::OutlinedTag)
                        ->placeholder('Choose a category')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->prefixIcon(Heroicon::OutlinedTrophy)
                        ->placeholder('For example, Basketball Men')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Scoring policy')
                ->columnSpanFull()
                ->description('How the result of this event turns into points. These lock once a result is approved.')
                ->icon(Heroicon::OutlinedScale)
                ->columns(2)
                ->schema([
                    Toggle::make('is_scored')
                        ->label('Scored')
                        ->default(true)
                        ->disabled(fn (?Event $record): bool => self::isLocked($record))
                        ->dehydrated()
                        ->helperText('Scored events add points to the standings.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Toggle::make('is_judged')
                        ->label('Judged')
                        ->default(false)
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::isLocked($record) || self::hasResults($record, $results))
                        ->dehydrated()
                        ->helperText(fn (?Event $record, EventResultGuard $results): string => self::lockedHint($record) ?? (self::hasResults($record, $results) ? 'Locked: this event already has results.' : 'Judged events collect scores from judges.'))
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Select::make('scoring_format')
                        ->label('Scoring format')
                        ->options(EventLabels::scoringFormatOptions())
                        ->default('rank_points')
                        ->required()
                        ->native(false)
                        ->disabled(fn (?Event $record): bool => self::isLocked($record))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedTrophy)
                        ->helperText(fn (?Event $record): ?string => self::lockedHint($record))
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Select::make('round_rule')
                        ->label('Round combination rule')
                        ->options(EventLabels::roundRuleOptions())
                        ->default('none')
                        ->required()
                        ->native(false)
                        ->disabled(fn (?Event $record): bool => self::isLocked($record))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedCalculator)
                        ->helperText(fn (?Event $record): ?string => self::lockedHint($record))
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Select::make('tie_policy')
                        ->label('Tie policy')
                        ->options(EventLabels::tiePolicyOptions())
                        ->default('average')
                        ->required()
                        ->native(false)
                        ->disabled(fn (?Event $record): bool => self::isLocked($record))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedScale)
                        ->helperText(fn (?Event $record): ?string => self::lockedHint($record))
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Select::make('forfeit_policy')
                        ->label('Forfeit policy')
                        ->options(EventLabels::forfeitPolicyOptions())
                        ->default('close_gap')
                        ->required()
                        ->native(false)
                        ->disabled(fn (?Event $record): bool => self::isLocked($record))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedArrowsUpDown)
                        ->helperText(fn (?Event $record): ?string => self::lockedHint($record))
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Release')
                ->columnSpanFull()
                ->description('When approved results of this event reach the public page.')
                ->icon(Heroicon::OutlinedClock)
                ->columns(2)
                ->schema([
                    TextInput::make('release_delay_override')
                        ->label('Release delay override')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->suffix('minutes')
                        ->placeholder('Edition default')
                        ->helperText('Leave empty to use the delay of the edition.')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $categories = self::categoryOptions(resolve(CategoryList::class));

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('sessions'))
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->description(fn (Event $record): string => $categories[$record->category_id] ?? '')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category_id')
                    ->label('Category')
                    ->badge()
                    ->color('gray')
                    ->icon(Heroicon::OutlinedTag)
                    ->formatStateUsing(fn (int $state): string => $categories[$state] ?? '')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('scoring_format')
                    ->label('Format')
                    ->badge(),
                IconColumn::make('is_scored')
                    ->label('Scored')
                    ->boolean()
                    ->tooltip(fn (Event $record): string => $record->is_scored ? 'Adds points to the standings' : 'Does not add points')
                    ->toggleable(),
                IconColumn::make('is_judged')
                    ->label('Judged')
                    ->boolean()
                    ->tooltip(fn (Event $record): string => $record->is_judged ? 'Scored by judges' : 'Result entered by a volunteer')
                    ->toggleable(),
                TextColumn::make('sessions_count')
                    ->label('Sessions')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('locked')
                    ->label('Locked')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedLockClosed)
                    ->falseIcon(Heroicon::OutlinedLockOpen)
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn (Event $record): string => $record->hasApprovedResult() ? 'A result is approved' : 'No approved result yet')
                    ->state(fn (Event $record): bool => $record->hasApprovedResult()),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->options($categories),
            ])
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateHeading('No events yet')
            ->emptyStateDescription('Events of the current edition appear here. Create the first one to start scheduling and scoring.')
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->emptyStateActions([
                Action::make('createEvent')
                    ->label('New event')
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
     * @return array<class-string<RelationManager>|RelationGroup|RelationManagerConfiguration>
     */
    public static function getRelations(): array
    {
        return [
            SessionsRelationManager::class,
            EntriesRelationManager::class,
            PointsTableRelationManager::class,
            VolunteerAssignmentsRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Event $record, DeleteEventAction $deleteEvent): bool {
                try {
                    $deleteEvent->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                return true;
            });
    }

    /**
     * @return array<int, string>
     */
    private static function categoryOptions(CategoryList $categories): array
    {
        $options = [];

        foreach ($categories->all() as $category) {
            $options[$category->id] = $category->name;
        }

        return $options;
    }

    private static function isLocked(?Event $record): bool
    {
        return $record instanceof Event && $record->hasApprovedResult();
    }

    private static function hasResults(?Event $record, EventResultGuard $results): bool
    {
        return $record instanceof Event && $results->hasResults($record->id);
    }

    private static function lockedHint(?Event $record): ?string
    {
        return self::isLocked($record) ? 'Locked: a result is already approved. Request a reopen from COA to change it.' : null;
    }
}
