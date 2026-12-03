<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Standings\Actions\RecordAdditionAction;
use App\Features\Standings\Actions\RecordAdditionRankingAction;
use App\Features\Standings\Actions\RemoveAdditionAction;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\DeliberationData;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Support\PointsText;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\AdditionFormData;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Components\Notification\ActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\DeliberationPanel;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Support\Clock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use UnitEnum;

final class AdditionsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlusCircle;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Results;

    protected static ?string $navigationLabel = 'Additions';

    protected static ?string $title = 'Additions';

    protected static ?string $slug = 'additions';

    protected static ?int $navigationSort = 2;

    #[Locked]
    public ?int $editionId = null;

    #[Locked]
    public string $editionName = '';

    private CurrentEdition $editions;

    private DeliberationPanel $deliberationPanel;

    private Clock $clock;

    private ?DeliberationData $deliberationLoaded = null;

    private ?EditionData $editionLoaded = null;

    /**
     * @var array{teams: array<int, string>, events: array<int, string>}|null
     */
    private ?array $namesLoaded = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('award', StandingSnapshot::class);
    }

    public function boot(CurrentEdition $editions, DeliberationPanel $deliberationPanel, Clock $clock): void
    {
        $this->editions = $editions;
        $this->deliberationPanel = $deliberationPanel;
        $this->clock = $clock;
        $this->deliberationLoaded = null;
        $this->editionLoaded = null;
        $this->namesLoaded = null;
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);

        $edition = $this->editions->resolve();

        $this->editionId = $edition?->id;
        $this->editionName = $edition->name ?? '';
    }

    public function getSubheading(): ?string
    {
        return $this->editionId === null ? null : 'Edition: '.$this->editionName.'. Special awards and daily rankings that SSG decides and COA encodes. Each adds to the team total only, never to an event, a category or a place.';
    }

    public function content(Schema $schema): Schema
    {
        if ($this->editionId === null) {
            return $schema->components([
                Callout::make('There is no active or selected edition')
                    ->description('Create and activate an edition first.')
                    ->warning(),
            ]);
        }

        return $schema->components([
            Callout::make('Additions are frozen')
                ->key('frozen')
                ->description(fn (): string => 'The final deliberation is finalized, so no addition can be recorded or removed. '.$this->deliberationPanel->summary($this->deliberation()))
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('success')
                ->visible(fn (): bool => $this->deliberation()->isFinalized()),
            Callout::make('Additions are closed')
                ->key('closed')
                ->description('Additions are recorded and removed only while the edition is active.')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('gray')
                ->visible(fn (): bool => ! $this->deliberation()->isFinalized() && ! $this->isEditionActive()),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Addition::query()->where('edition_id', $this->editionId ?? 0)->with('awardWinner:id,addition_id,winner_names'))
            ->columns([
                TextColumn::make('awarded_on')
                    ->label('Day')
                    ->date('j M Y')
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('title')
                    ->label('Title')
                    ->weight(FontWeight::Bold)
                    ->description(fn (Addition $record): string => $record->note ?? '')
                    ->wrap()
                    ->sortable(),
                TextColumn::make('team_id')
                    ->label('Team')
                    ->formatStateUsing(fn (int $state): string => $this->names()['teams'][$state] ?? 'Team '.$state)
                    ->visibleFrom('md'),
                TextColumn::make('event_id')
                    ->label('Event')
                    ->formatStateUsing(fn (int $state): string => $this->names()['events'][$state] ?? 'Event '.$state)
                    ->placeholder('Standalone')
                    ->wrap()
                    ->visibleFrom('md'),
                TextColumn::make('place')
                    ->label('Place')
                    ->placeholder('-'),
                TextColumn::make('awardWinner.id')
                    ->label('Award winner')
                    ->formatStateUsing(function (Addition $record): string {
                        $names = $record->awardWinner?->namesText() ?? '';

                        return $names === '' ? 'The team' : $names;
                    })
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('points_tenths')
                    ->label('Points')
                    ->formatStateUsing(fn (int $state): string => PointsText::fromTenths($state))
                    ->weight(FontWeight::Bold)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn (Addition $record): string => $record->isActive() ? 'Active' : 'Removed')
                    ->badge()
                    ->icon(fn (Addition $record): Heroicon => $record->isActive() ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedArrowUturnLeft)
                    ->color(fn (Addition $record): string => $record->isActive() ? 'success' : 'gray')
                    ->description(fn (Addition $record): string => $record->removal_reason ?? '')
                    ->wrap(),
            ])
            ->filters([
                Filter::make('active')
                    ->label('Active only')
                    ->toggle()
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->whereNull('removed_at')),
                SelectFilter::make('awarded_on')
                    ->label('Day')
                    ->options(fn (): array => $this->days())
                    ->query(fn (Builder $query, array $data): Builder => is_string($data['value'] ?? null) && $data['value'] !== '' ? $query->whereDate('awarded_on', $data['value']) : $query),
                SelectFilter::make('title')
                    ->label('Title')
                    ->options(fn (): array => $this->titles()),
                SelectFilter::make('team_id')
                    ->label('Team')
                    ->options(fn (): array => $this->names()['teams']),
                SelectFilter::make('event_id')
                    ->label('Event')
                    ->options(fn (): array => $this->names()['events']),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('awarded_on')->orderBy('id'))
            ->recordActions([$this->removeAction()])
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateIcon(Heroicon::OutlinedPlusCircle)
            ->emptyStateHeading('No additions yet')
            ->emptyStateDescription('A special award or a daily ranking that COA records appears here and adds to the team total at once.');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->recordAction(),
            $this->recordRankingAction(),
            ExportTableAction::make()
                ->report(ReportKind::Additions)
                ->edition(fn (): ?int => $this->editionId)
                ->visible(fn (): bool => $this->editionId !== null && ExportTableAction::allows(ReportKind::Additions)),
        ];
    }

    private function recordAction(): Action
    {
        return Action::make('recordAddition')
            ->label('Record addition')
            ->icon(Heroicon::OutlinedPlusCircle)
            ->color('primary')
            ->visible(fn (): bool => $this->canChangeAdditions())
            ->modalHeading('Record an addition')
            ->modalDescription('The points add to the team total and the overall standing only. Event points, category points, places, medals and tie decisions stay as they are.')
            ->modalSubmitActionLabel('Record addition')
            ->schema(fn (): array => [
                TextInput::make('title')
                    ->label('Title')
                    ->helperText('For example Best Debater.')
                    ->required()
                    ->minLength(AdditionData::MINIMUM_TITLE_LENGTH)
                    ->maxLength(AdditionData::MAXIMUM_TITLE_LENGTH),
                Select::make('team_id')
                    ->label('Team')
                    ->options(fn (): array => $this->names()['teams'])
                    ->required()
                    ->native(false),
                $this->pointsInput('points'),
                $this->dayInput(),
                Select::make('event_id')
                    ->label('Event')
                    ->helperText('Optional. The team must have a place in its official result.')
                    ->options(fn (): array => $this->names()['events'])
                    ->native(false),
                TextInput::make('place')
                    ->label('Place')
                    ->helperText('Optional.')
                    ->integer()
                    ->minValue(1),
                Textarea::make('note')
                    ->label('Note')
                    ->maxLength(AdditionData::MAXIMUM_NOTE_LENGTH)
                    ->rows(2),
            ])
            ->action(function (array $data, RecordAdditionAction $recordAddition): void {
                abort_if($this->editionId === null, 404);

                try {
                    $recordAddition->execute(PanelActor::current(), AdditionFormData::from($this->editionId, $data));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Addition recorded')->send();
            });
    }

    private function recordRankingAction(): Action
    {
        return Action::make('recordRanking')
            ->label('Record ranking')
            ->icon(Heroicon::OutlinedListBullet)
            ->color('gray')
            ->visible(fn (): bool => $this->canChangeAdditions())
            ->modalHeading('Record a daily ranking')
            ->modalDescription('One addition per team for the same title and day, for example War on Waste. Every team of the edition is listed. Teams may share a place and points, and the place is optional. Remove the row of a team that gets no points. Nothing is saved if any row is refused.')
            ->modalSubmitActionLabel('Record ranking')
            ->schema(fn (): array => [
                TextInput::make('title')
                    ->label('Title')
                    ->helperText('For example War on Waste.')
                    ->required()
                    ->minLength(AdditionData::MINIMUM_TITLE_LENGTH)
                    ->maxLength(AdditionData::MAXIMUM_TITLE_LENGTH),
                $this->dayInput(),
                $this->pointsInput('same_points')
                    ->label('Same points for every team')
                    ->helperText('Optional. Fill it to give every listed team these points, for example 200 for a WOW award. Leave it empty to enter points per team.')
                    ->required(false)
                    ->live(onBlur: true),
                Repeater::make('rows')
                    ->label('Teams')
                    ->schema([
                        Hidden::make('team_id'),
                        TextInput::make('place')
                            ->label('Place')
                            ->helperText('Optional.')
                            ->integer()
                            ->minValue(1),
                        $this->pointsInput('points')
                            ->hidden(fn (Get $get): bool => filled($get('../../same_points'))),
                    ])
                    ->columns(2)
                    ->default(fn (): array => array_map(static fn (int $teamId): array => ['team_id' => $teamId], array_keys($this->names()['teams'])))
                    ->itemLabel(fn (array $state): string => $this->names()['teams'][FormValues::integer($state['team_id'] ?? null)] ?? 'Team')
                    ->addable(false)
                    ->reorderable(false)
                    ->minItems(1),
            ])
            ->action(function (array $data, RecordAdditionRankingAction $recordRanking): void {
                abort_if($this->editionId === null, 404);

                try {
                    $recordRanking->execute(PanelActor::current(), AdditionFormData::ranking($this->editionId, $data));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Ranking recorded')->send();
            });
    }

    private function removeAction(): Action
    {
        return Action::make('removeAddition')
            ->label('Remove')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (Addition $record): bool => $record->isActive() && $record->awardWinner === null && $this->canChangeAdditions())
            ->modalHeading(fn (Addition $record): string => 'Remove the addition: '.$record->title)
            ->modalDescription('The addition stops counting. It stays on record with who removed it, when and why.')
            ->modalSubmitActionLabel('Remove addition')
            ->schema([
                Textarea::make('reason')
                    ->label('Why it is removed')
                    ->required()
                    ->minLength(AdditionData::MINIMUM_REASON_LENGTH)
                    ->maxLength(AdditionData::MAXIMUM_REASON_LENGTH)
                    ->rows(3),
            ])
            ->action(function (array $data, Addition $record, RemoveAdditionAction $remove): void {
                abort_if($this->editionId === null, 404);

                try {
                    $remove->execute(PanelActor::current(), $this->editionId, $record->id, FormValues::text($data['reason'] ?? null));
                } catch (ProblemException $problemException) {
                    ActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Addition removed')->send();
            });
    }

    private function pointsInput(string $name): TextInput
    {
        return TextInput::make($name)
            ->label('Points')
            ->helperText('One decimal place at most, for example 75 or 2.5.')
            ->required()
            ->regex('/^\d{1,6}(\.\d)?$/');
    }

    private function dayInput(): DatePicker
    {
        $edition = $this->edition();
        $today = $this->clock->now()->setTimezone(DisplayTimezone::name())->toDateString();

        return DatePicker::make('awarded_on')
            ->label('Day')
            ->helperText('The day it counts in, Manila time.')
            ->required()
            ->default($today)
            ->minDate($edition?->startsOn->toDateString())
            ->maxDate(min($today, $edition?->endsOn->toDateString() ?? $today));
    }

    private function canChangeAdditions(): bool
    {
        return $this->editionId !== null
            && self::canAccess()
            && $this->isEditionActive()
            && $this->deliberation()->status->canChangeAdditions();
    }

    private function isEditionActive(): bool
    {
        return $this->edition()?->status === EditionStatus::Active;
    }

    private function edition(): ?EditionData
    {
        if ($this->editionId === null) {
            return null;
        }

        return $this->editionLoaded ??= $this->editions->find($this->editionId);
    }

    private function deliberation(): DeliberationData
    {
        return $this->deliberationLoaded ??= $this->deliberationPanel->of($this->editionId ?? 0);
    }

    /**
     * @return array{teams: array<int, string>, events: array<int, string>}
     */
    private function names(): array
    {
        return $this->namesLoaded ??= $this->deliberationPanel->names($this->editionId ?? 0);
    }

    /**
     * @return array<string, string>
     */
    private function days(): array
    {
        $days = [];

        foreach (Addition::query()->where('edition_id', $this->editionId ?? 0)->distinct()->orderByDesc('awarded_on')->get(['awarded_on']) as $addition) {
            $days[$addition->awarded_on->toDateString()] = $addition->awarded_on->format('j M Y');
        }

        return $days;
    }

    /**
     * @return array<string, string>
     */
    private function titles(): array
    {
        $titles = [];

        foreach (Addition::query()->where('edition_id', $this->editionId ?? 0)->distinct()->orderBy('title')->get(['title']) as $addition) {
            $titles[$addition->title] = $addition->title;
        }

        return $titles;
    }
}
