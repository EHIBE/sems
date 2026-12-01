<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Volunteers\RelationManagers;

use App\Features\Accounts\Models\User;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\DTOs\AssignedRoundData;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Filament\Components\Support\DisplayTimezone;
use App\Filament\Tabulator\Resources\Events\EventReadOnlyResource;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

final class AssignedRoundsRelationManager extends RelationManager
{
    private const int PER_PAGE = 25;

    protected static string $relationship = 'assignedRounds';

    protected static ?string $title = 'Assigned rounds';

    /**
     * @var list<AssignedRoundData>|null
     */
    private ?array $assigned = null;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof User
            && $ownerRecord->role === Role::Volunteer
            && Gate::allows('view', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    protected function makeTable(): Table
    {
        return Table::make($this)->heading(self::$title);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (array $filters, int|string $page, int|string $recordsPerPage): LengthAwarePaginator => $this->paginated($filters, (int) $page, (int) $recordsPerPage))
            ->columns([
                TextColumn::make('day')
                    ->label('Day')
                    ->placeholder('Not set')
                    ->visibleFrom('md'),
                TextColumn::make('date')
                    ->label('Date')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->placeholder('Not scheduled')
                    ->visibleFrom('md'),
                TextColumn::make('time')
                    ->label('Time')
                    ->icon(Heroicon::OutlinedClock)
                    ->placeholder('Not scheduled'),
                TextColumn::make('venue')
                    ->label('Venue')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->placeholder('Not set')
                    ->visibleFrom('md'),
                TextColumn::make('event')
                    ->label('Event')
                    ->weight('bold')
                    ->url(fn (array $record): ?string => is_int($record['event_id'] ?? null) ? EventReadOnlyResource::getUrl('view', ['record' => $record['event_id']]) : null),
                TextColumn::make('round')
                    ->label('Round')
                    ->visibleFrom('md'),
                TextColumn::make('matchup')
                    ->label('Matchup')
                    ->placeholder('Every entry')
                    ->wrap()
                    ->visibleFrom('md'),
                IconColumn::make('primary')
                    ->label('Primary')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedStar)
                    ->falseIcon(Heroicon::OutlinedMinus)
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Result')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Not entered' ? 'gray' : 'info'),
            ])
            ->filters([
                SelectFilter::make('day')
                    ->label('Day')
                    ->options(fn (): array => $this->dayOptions()),
                SelectFilter::make('event')
                    ->label('Event')
                    ->options(fn (): array => $this->eventOptions()),
            ])
            ->emptyStateHeading('No rounds assigned')
            ->emptyStateDescription('Assign this volunteer to rounds from the Volunteers tab of an event.')
            ->emptyStateIcon(Heroicon::OutlinedQueueList)
            ->defaultPaginationPageOption(self::PER_PAGE)
            ->paginationPageOptions([self::PER_PAGE]);
    }

    /**
     * @param  array<array-key, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginated(array $filters, int $page, int $perPage): LengthAwarePaginator
    {
        $day = $this->filterValue($filters, 'day');
        $eventId = $this->filterValue($filters, 'event');
        $rounds = array_values(array_filter(
            $this->assigned(),
            static fn (AssignedRoundData $round): bool => ($day === null || $round->dayNumber === $day) && ($eventId === null || (string) $round->eventId === $eventId),
        ));
        $perPage = max(1, min(self::PER_PAGE, $perPage));
        $page = max(1, $page);
        $slice = array_slice($rounds, ($page - 1) * $perPage, $perPage);
        $states = $this->states($slice);
        $records = [];

        foreach ($slice as $round) {
            $records[$round->id] = $this->record($round, $states[$round->id] ?? 'Not entered');
        }

        return new LengthAwarePaginator($records, count($rounds), $perPage, $page);
    }

    /**
     * @param  list<AssignedRoundData>  $rounds
     * @return array<int, string> The state of the newest result of each round, keyed by round id
     */
    private function states(array $rounds): array
    {
        $eventIds = array_values(array_unique(array_map(static fn (AssignedRoundData $round): int => $round->eventId, $rounds)));
        $latest = $eventIds === [] ? [] : resolve(ResultVersions::class)->latestPerScopeForEvents($eventIds);
        $states = [];

        foreach ($rounds as $round) {
            $version = $latest[$round->eventId][$round->id] ?? null;

            if ($version !== null) {
                $states[$round->id] = $version->state->getLabel();
            }
        }

        return $states;
    }

    /**
     * @return array<string, mixed>
     */
    private function record(AssignedRoundData $round, string $status): array
    {
        $timezone = DisplayTimezone::name();
        $startsAt = $round->startsAt?->setTimezone($timezone);
        $endsAt = $round->endsAt?->setTimezone($timezone);

        return [
            'id' => $round->id,
            'event_id' => $round->eventId,
            'day' => $round->dayNumber === null ? null : $this->dayLabel($round->dayNumber),
            'date' => $startsAt?->format('D, M j, Y'),
            'time' => $startsAt instanceof CarbonImmutable ? $startsAt->format('g:i A').($endsAt instanceof CarbonImmutable ? ' to '.$endsAt->format('g:i A') : '') : null,
            'venue' => $round->venueName,
            'event' => $round->eventName,
            'round' => $round->name,
            'matchup' => $round->matchup(),
            'primary' => $round->isPrimary,
            'status' => $status,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function dayOptions(): array
    {
        $options = [];

        foreach ($this->assigned() as $round) {
            if ($round->dayNumber !== null) {
                $options[$round->dayNumber] = $this->dayLabel($round->dayNumber);
            }
        }

        ksort($options, SORT_NUMERIC);

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private function eventOptions(): array
    {
        $options = [];

        foreach ($this->assigned() as $round) {
            $options[$round->eventId] = $round->eventName;
        }

        asort($options);

        return $options;
    }

    /**
     * @param  array<array-key, mixed>  $filters
     */
    private function filterValue(array $filters, string $name): ?string
    {
        $filter = $filters[$name] ?? null;
        $value = is_array($filter) ? ($filter['value'] ?? null) : null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return list<AssignedRoundData>
     */
    private function assigned(): array
    {
        $owner = $this->getOwnerRecord();

        return $this->assigned ??= $owner instanceof User ? resolve(EventsForVolunteer::class)->assignedRounds($owner->id) : [];
    }

    private function dayLabel(string $dayNumber): string
    {
        return 'Day '.rtrim(rtrim($dayNumber, '0'), '.');
    }
}
