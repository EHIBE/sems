<?php

declare(strict_types=1);

namespace App\Features\Editions\Filament\Ssg\Resources;

use App\Features\Editions\Actions\ActivateEditionAction;
use App\Features\Editions\Actions\CloseEditionAction;
use App\Features\Editions\Actions\CreateRehearsalEditionAction;
use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\ResultsWaitingForReleaseException;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages\CreateEdition;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages\EditEdition;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages\ListEditions;
use App\Features\Editions\Filament\Support\EditionFormData;
use App\Features\Editions\Filament\Support\PanelActor;
use App\Features\Editions\Filament\Support\ProblemNotification;
use App\Features\Editions\Models\Edition;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * @extends resource<Edition>
 */
final class EditionResource extends Resource
{
    protected static ?string $model = Edition::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Edition';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Text::make(fn (?Edition $record): string => $record instanceof Edition ? self::describe($record) : '')
                ->visibleOn('edit'),
            ...self::fields(),
        ]);
    }

    /**
     * @return array<int, TextInput|DatePicker>
     */
    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->label('Name')
                ->required()
                ->trim()
                ->maxLength(255),
            TextInput::make('year')
                ->label('Year')
                ->required()
                ->integer()
                ->minValue(1000)
                ->maxValue(9999),
            DatePicker::make('starts_on')
                ->label('Starts on')
                ->required()
                ->native(false),
            DatePicker::make('ends_on')
                ->label('Ends on')
                ->required()
                ->native(false)
                ->afterOrEqual('starts_on'),
            TextInput::make('release_delay_minutes')
                ->label('Release delay (minutes)')
                ->helperText('How long a verified result waits before the public page shows it. An event can override this.')
                ->required()
                ->integer()
                ->minValue(0)
                ->maxValue(65535)
                ->default(Edition::DEFAULT_RELEASE_DELAY_MINUTES),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('year')
                    ->label('Year')
                    ->sortable(),
                TextColumn::make('kind')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (EditionKind $state): string => ucfirst($state->value))
                    ->color(fn (EditionKind $state): string => $state === EditionKind::Real ? 'success' : 'warning'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (EditionStatus $state): string => ucfirst($state->value))
                    ->color(fn (EditionStatus $state): string => match ($state) {
                        EditionStatus::Active => 'success',
                        EditionStatus::Draft => 'gray',
                        EditionStatus::Closed => 'danger',
                    }),
                TextColumn::make('starts_on')
                    ->label('Starts on')
                    ->date()
                    ->sortable(),
                TextColumn::make('ends_on')
                    ->label('Ends on')
                    ->date()
                    ->sortable(),
                TextColumn::make('release_delay_minutes')
                    ->label('Release delay (minutes)')
                    ->numeric(),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->label('Type')
                    ->options([
                        EditionKind::Real->value => 'Real',
                        EditionKind::Rehearsal->value => 'Rehearsal',
                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        EditionStatus::Draft->value => 'Draft',
                        EditionStatus::Active->value => 'Active',
                        EditionStatus::Closed->value => 'Closed',
                    ]),
            ])
            ->defaultSort('starts_on', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->recordActions([
                EditAction::make(),
                self::makeActivateAction(),
                self::makeCloseAction(),
            ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListEditions::route('/'),
            'create' => CreateEdition::route('/create'),
            'edit' => EditEdition::route('/{record}/edit'),
        ];
    }

    public static function makeActivateAction(): Action
    {
        return Action::make('activate')
            ->label('Activate')
            ->icon(Heroicon::OutlinedPlay)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('Activating a real edition publishes its released results on the public page. Only one real edition can be active at a time.')
            ->authorize('activate')
            ->visible(fn (Edition $record): bool => $record->status !== EditionStatus::Active)
            ->action(function (Edition $record, ActivateEditionAction $activate): void {
                try {
                    $activate->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return;
                }

                Notification::make()->success()->title('Edition activated')->send();
            });
    }

    public static function makeCloseAction(): Action
    {
        return Action::make('close')
            ->label('Close')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(fn (Edition $record, EditionCloseGuard $guard): string => self::closeDescription($record, $guard))
            ->authorize('close')
            ->visible(fn (Edition $record): bool => $record->status !== EditionStatus::Closed)
            ->action(function (Edition $record, CloseEditionAction $close): void {
                try {
                    $close->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return;
                }

                Notification::make()->success()->title('Edition closed')->send();
            });
    }

    public static function makeCreateRehearsalAction(): Action
    {
        return Action::make('createRehearsal')
            ->label('Create rehearsal edition')
            ->icon(Heroicon::OutlinedBeaker)
            ->authorize('createRehearsal', Edition::class)
            ->modalHeading('Create rehearsal edition')
            ->modalDescription('A rehearsal edition holds fake data for training. Its results never reach the public page or any real group.')
            ->schema(self::fields())
            ->action(function (array $data, CreateRehearsalEditionAction $createRehearsal): void {
                /** @var array<string, mixed> $data */
                try {
                    $createRehearsal->execute(PanelActor::current(), EditionFormData::rehearsal($data));
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return;
                }

                Notification::make()->success()->title('Rehearsal edition created')->send();
            });
    }

    private static function closeDescription(Edition $edition, EditionCloseGuard $guard): string
    {
        $description = 'Closing an edition stops new releases. Its last published standings stay visible.';

        if ($edition->kind !== EditionKind::Real) {
            return $description;
        }

        $waiting = $guard->unpublishedResults($edition->id);

        return $waiting > 0 ? $description.' '.ResultsWaitingForReleaseException::describe($waiting) : $description;
    }

    private static function describe(Edition $edition): string
    {
        return ucfirst($edition->kind->value).' edition, '.$edition->status->value.'.';
    }
}
