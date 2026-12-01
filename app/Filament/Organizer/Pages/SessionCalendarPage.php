<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Pages;

use App\Features\Directory\Contracts\VenueList;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Actions\RescheduleSessionAction;
use App\Features\Events\DTOs\RescheduleSessionData;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Reporting\Enums\ReportKind;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\EventActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\BrandingLabel;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Throwable;
use UnitEnum;

final class SessionCalendarPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Sessions calendar';

    protected static ?string $title = 'Sessions calendar';

    protected static ?string $slug = 'sessions-calendar';

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Events;

    protected static ?int $navigationSort = 30;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', EventSession::class);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [ExportTableAction::make()->report(ReportKind::Schedule)];
    }

    public function table(Table $table): Table
    {
        $venues = $this->venueOptions(resolve(VenueList::class));
        $timezone = DisplayTimezone::name();

        return $table
            ->query(fn (): Builder => $this->sessionsQuery())
            ->columns([
                TextColumn::make('starts_at')
                    ->label('Day')
                    ->dateTime('D j M Y', $timezone)
                    ->sortable(),
                TextColumn::make('time')
                    ->label('Time')
                    ->state(fn (EventSession $record): string => $record->starts_at->setTimezone($timezone)->format('H:i')
                        .($record->ends_at instanceof CarbonImmutable ? ' - '.$record->ends_at->setTimezone($timezone)->format('H:i') : '')),
                TextColumn::make('event.name')
                    ->label('Event')
                    ->description(fn (EventSession $record): ?string => $record->label)
                    ->searchable(),
                TextColumn::make('label')
                    ->label('Round')
                    ->placeholder('None')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('venue_id')
                    ->label('Venue')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '' : ($venues[$state] ?? ''))
                    ->placeholder('Not set')
                    ->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('venue_id')
                    ->label('Venue')
                    ->options($venues),
                Filter::make('day')
                    ->label('Day')
                    ->schema([
                        DatePicker::make('day')
                            ->label('Day')
                            ->timezone($timezone),
                    ])
                    ->query(function (Builder $query, array $data) use ($timezone): Builder {
                        /** @var array<string, mixed> $data */
                        $filtered = $this->filterByDay($query, $data, $timezone);

                        return $filtered;
                    }),
            ])
            ->defaultSort('starts_at')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateHeading('No sessions scheduled')
            ->emptyStateDescription('Sessions of the events of the current edition appear here once they are added to an event.')
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->recordActions([
                $this->rescheduleAction($venues, $timezone),
            ]);
    }

    /**
     * @param  array<int, string>  $venues
     */
    private function rescheduleAction(array $venues, string $timezone): Action
    {
        return Action::make('reschedule')
            ->label('Reschedule')
            ->icon(Heroicon::OutlinedClock)
            ->modalHeading('Reschedule session')
            ->modalDescription('The change is logged, and '.BrandingLabel::role(Role::Organizer).'s, assigned volunteers and judges, '.BrandingLabel::tabulator().' and '.BrandingLabel::publication().' are notified.')
            ->fillForm(fn (EventSession $record): array => [
                'venue_id' => $record->venue_id,
                'starts_at' => $record->starts_at->utc()->format('Y-m-d H:i:s'),
                'ends_at' => $record->ends_at?->utc()->format('Y-m-d H:i:s'),
            ])
            ->schema([
                Section::make('New time')
                    ->description('Times are in '.$timezone.' time.')
                    ->icon(Heroicon::OutlinedClock)
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label('Starts')
                            ->required()
                            ->seconds(false)
                            ->timezone($timezone)
                            ->prefixIcon(Heroicon::OutlinedCalendarDays)
                            ->columnSpan(['default' => 2, 'md' => 1]),
                        DateTimePicker::make('ends_at')
                            ->label('Ends')
                            ->seconds(false)
                            ->timezone($timezone)
                            ->after('starts_at')
                            ->prefixIcon(Heroicon::OutlinedCalendarDays)
                            ->columnSpan(['default' => 2, 'md' => 1]),
                    ]),
                Section::make('Venue and reason')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->columns(2)
                    ->schema([
                        Select::make('venue_id')
                            ->label('Venue')
                            ->options($venues)
                            ->searchable()
                            ->native(false)
                            ->prefixIcon(Heroicon::OutlinedMapPin)
                            ->placeholder('Not set')
                            ->columnSpanFull(),
                        Textarea::make('reason')
                            ->label('Reason')
                            ->maxLength(500)
                            ->placeholder('Why the session moves')
                            ->helperText('Shown to the people who are notified.')
                            ->columnSpanFull(),
                    ]),
            ])
            ->action(function (EventSession $record, array $data, RescheduleSessionAction $reschedule): void {
                /** @var array<string, mixed> $data */
                try {
                    $reschedule->execute(PanelActor::current(), $this->rescheduleData($record->id, $data));
                } catch (ProblemException $problemException) {
                    EventActionFeedback::halt($problemException);
                }

                Notification::make()->success()->title('Session rescheduled')->send();
            });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function rescheduleData(int $sessionId, array $data): RescheduleSessionData
    {
        $venue = $data['venue_id'] ?? null;
        $reason = $data['reason'] ?? null;

        return new RescheduleSessionData(
            sessionId: $sessionId,
            venueId: is_numeric($venue) ? (int) $venue : null,
            startsAt: $this->moment($data['starts_at'] ?? null, 'starts_at') ?? throw EventValidationException::field('starts_at', 'The start time is required.'),
            endsAt: $this->moment($data['ends_at'] ?? null, 'ends_at'),
            reason: is_string($reason) && trim($reason) !== '' ? trim($reason) : null,
        );
    }

    private function moment(mixed $value, string $field): ?CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'UTC')->utc();
        } catch (Throwable) {
            throw EventValidationException::field($field, 'The date and time are not valid.');
        }
    }

    /**
     * @return Builder<EventSession>
     */
    private function sessionsQuery(): Builder
    {
        $edition = EditionScope::current();

        $query = EventSession::query()->with('event:id,edition_id,name');

        if (! $edition instanceof EditionData) {
            return $query->whereKey([]);
        }

        return $query->whereIn(
            'event_id',
            Event::query()->where('edition_id', $edition->id)->select('id'),
        );
    }

    /**
     * @param  Builder<EventSession>  $query
     * @param  array<string, mixed>  $data
     * @return Builder<EventSession>
     */
    private function filterByDay(Builder $query, array $data, string $timezone): Builder
    {
        $day = $data['day'] ?? null;

        if (! is_string($day) || $day === '') {
            return $query;
        }

        $start = CarbonImmutable::parse($day, $timezone)->startOfDay();

        return $query->whereBetween('starts_at', [$start->utc(), $start->endOfDay()->utc()]);
    }

    /**
     * @return array<int, string>
     */
    private function venueOptions(VenueList $venues): array
    {
        $options = [];

        foreach ($venues->all() as $venue) {
            $options[$venue->id] = $venue->name;
        }

        return $options;
    }
}
