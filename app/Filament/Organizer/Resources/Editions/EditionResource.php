<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Editions;

use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Editions\Actions\ActivateEditionAction;
use App\Features\Editions\Actions\CloseEditionAction;
use App\Features\Editions\Actions\CreateRehearsalEditionAction;
use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Exceptions\ResultsWaitingForReleaseException;
use App\Features\Editions\Models\Edition;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\EditionFormData;
use App\Filament\Components\Infolists\CredentialModal;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Organizer\Resources\Editions\Pages\CreateEdition;
use App\Filament\Organizer\Resources\Editions\Pages\EditEdition;
use App\Filament\Organizer\Resources\Editions\Pages\ListEditions;
use App\Filament\Organizer\Resources\Editions\Schemas\EditionForm;
use App\Filament\Organizer\Resources\Editions\Tables\EditionTable;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * @extends resource<Edition>
 */
final class EditionResource extends Resource
{
    protected static ?string $model = Edition::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Edition;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return EditionForm::configure($schema);
    }

    /**
     * @return array<int, Section>
     */
    public static function fields(): array
    {
        return Edition::getForm();
    }

    public static function table(Table $table): Table
    {
        return EditionTable::configure($table);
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
            ->schema([
                ...self::fields(),
                Toggle::make('copy_real')
                    ->label('Copy the real edition')
                    ->helperText('Copies the events, rounds, entries, points, judging setups with new PINs, awards and tie-break rules of the active real edition, never any result. Fake volunteer and judge accounts are created and shown once.')
                    ->default(false),
            ])
            ->action(function (array $data, CreateRehearsalEditionAction $createRehearsal, ListEditions $livewire): void {
                /** @var array<string, mixed> $data */
                $sourceId = ($data['copy_real'] ?? false) === true ? Edition::query()->where('kind', EditionKind::Real->value)->where('status', EditionStatus::Active->value)->value('id') : null;

                try {
                    $created = $createRehearsal->execute(PanelActor::current(), EditionFormData::rehearsal($data, is_int($sourceId) ? $sourceId : null));
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return;
                }

                Notification::make()->success()->title('Rehearsal edition created')->send();

                if ($created->volunteerUserIds !== [] || $created->judgeAssignmentIds !== []) {
                    $livewire->replaceMountedAction(CredentialModal::NAME, CredentialModal::arguments(CredentialKey::PASSWORD, $created->volunteerUserIds, $created->judgeAssignmentIds));
                }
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
}
