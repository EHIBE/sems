<?php

declare(strict_types=1);

namespace App\Filament\Components\RelationManagers;

use App\Features\Events\Contracts\EventSpans;
use App\Features\Events\DTOs\EventSpanData;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Support\SegmentRules;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Panel\StaffPanel;
use App\Filament\Components\Support\DisplayTimezone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\Page;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class SegmentsRelationManagerBase extends RelationManager
{
    private const string APPROVED = 'Approved';

    private const string LOCKED = 'Locked';

    private const string AWAITING = 'Awaiting review';

    private const string NONE = 'No result';

    protected static string $relationship = 'segments';

    protected static ?string $title = 'Segments';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedRectangleStack;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Event
            && $ownerRecord->is_pageant
            && ! $ownerRecord->isSegment()
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        $owner = $this->ownerPageant();
        $rules = resolve(SegmentRules::class);
        $ids = $this->segmentIds();
        $spans = $ids === [] ? [] : resolve(EventSpans::class)->forEvents($ids);
        $judges = $this->judgeCounts($ids);
        $volunteers = $this->volunteerCounts($ids);
        $latest = $ids === [] || Filament::getCurrentPanel()?->getId() === StaffPanel::Organizer->value ? [] : resolve(ResultVersions::class)->latestPerScopeForEvents($ids);
        $timezone = DisplayTimezone::name();

        return $table
            ->description(fn (): string => $this->isLocked()
                ? 'The segments and their weights are locked because a segment result is approved. Request a reopen to change them.'
                : 'Each segment is scored and approved on its own. Open one to set up its rounds, sessions, judges and entries.')
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Segment')
                    ->weight(FontWeight::SemiBold)
                    ->formatStateUsing(fn (string $state, Event $record): string => $rules->label($owner, $record)),
                TextColumn::make('is_judged')
                    ->label('Scored by')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Judges' : 'COA entry')
                    ->icon(fn (bool $state): Heroicon => $state ? Heroicon::OutlinedScale : Heroicon::OutlinedPencilSquare)
                    ->color(fn (bool $state): string => $state ? 'info' : 'gray'),
                TextColumn::make('segment_weight')
                    ->label('Weight')
                    ->suffix(' %')
                    ->summarize(Sum::make()->label('Total')->suffix(' %')),
                TextColumn::make('first_session')
                    ->label('First session')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->state(fn (Event $record): ?string => $this->spanText($spans[$record->id] ?? null, $timezone))
                    ->placeholder('Not scheduled')
                    ->visibleFrom('md'),
                TextColumn::make('judges')
                    ->label('Judges')
                    ->icon(Heroicon::OutlinedScale)
                    ->state(fn (Event $record): int => $judges[$record->id] ?? 0)
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'gray')
                    ->visibleFrom('md'),
                TextColumn::make('volunteers')
                    ->label('Volunteers')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->state(fn (Event $record): int => $volunteers[$record->id] ?? 0)
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'gray')
                    ->visibleFrom('md'),
                TextColumn::make('result')
                    ->label('Result')
                    ->badge()
                    ->state(fn (Event $record): string => $this->resultState($record, $latest[$record->id][0] ?? null))
                    ->icon(fn (string $state): Heroicon => match ($state) {
                        self::LOCKED => Heroicon::OutlinedLockClosed,
                        self::APPROVED => Heroicon::OutlinedCheckCircle,
                        self::AWAITING => Heroicon::OutlinedClock,
                        default => Heroicon::OutlinedMinusCircle,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        self::LOCKED, self::APPROVED => 'success',
                        self::AWAITING => 'warning',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id')
            ->paginated(false)
            ->emptyStateHeading('No segments yet')
            ->emptyStateDescription('Use Edit segments to add the segments of this pageant and their weights.')
            ->emptyStateIcon(Heroicon::OutlinedRectangleStack)
            ->recordUrl(fn (Event $record): ?string => $this->segmentUrl($record))
            ->recordActions(RowActionGroup::wrap([
                ...$this->segmentRecordActions(),
                Action::make('openSegment')
                    ->label('Open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Event $record): ?string => $this->segmentUrl($record)),
            ]))
            ->headerActions($this->segmentActions());
    }

    /**
     * @return array<int, Action>
     */
    protected function segmentActions(): array
    {
        return [];
    }

    /**
     * @return array<int, Action>
     */
    protected function segmentRecordActions(): array
    {
        return [];
    }

    protected function ownerPageant(): Event
    {
        $owner = $this->getOwnerRecord();

        if (! $owner instanceof Event) {
            abort(404);
        }

        return $owner;
    }

    /**
     * @return list<int>
     */
    protected function segmentIds(): array
    {
        $ids = [];

        foreach ($this->ownerPageant()->segments()->orderBy('id')->get(['id', 'parent_event_id']) as $segment) {
            $ids[] = $segment->id;
        }

        return $ids;
    }

    /**
     * @return array<int, string>
     */
    protected function segmentOptions(): array
    {
        $owner = $this->ownerPageant();
        $rules = resolve(SegmentRules::class);
        $options = [];

        foreach ($owner->segments()->orderBy('id')->get(['id', 'name', 'parent_event_id']) as $segment) {
            $options[$segment->id] = $rules->label($owner, $segment);
        }

        return $options;
    }

    protected function isLocked(): bool
    {
        $owner = $this->ownerPageant();

        return $owner->hasApprovedResult() || $owner->segments()->where(
            static fn (Builder $query): Builder => $query->whereNotNull('official_version_id')->orWhereNotNull('locked_at'),
        )->exists();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    private function judgeCounts(array $ids): array
    {
        $counts = [];

        if ($ids === []) {
            return $counts;
        }

        $setups = JudgingSetup::query()
            ->whereIn('event_id', $ids)
            ->withCount(['assignments' => static fn (Builder $query): Builder => $query->whereNull('removed_at')])
            ->get(['id', 'event_id']);

        foreach ($setups as $setup) {
            $counts[$setup->event_id] = $setup->assignments_count ?? 0;
        }

        return $counts;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    private function volunteerCounts(array $ids): array
    {
        $users = [];

        if ($ids === []) {
            return [];
        }

        foreach (VolunteerAssignment::query()->whereIn('event_id', $ids)->get(['id', 'event_id', 'user_id']) as $assignment) {
            $users[$assignment->event_id][$assignment->user_id] = true;
        }

        return array_map(count(...), $users);
    }

    private function resultState(Event $segment, ?ResultVersionData $latest): string
    {
        return match (true) {
            $segment->isLocked() => self::LOCKED,
            $segment->official_version_id !== null => self::APPROVED,
            $latest instanceof ResultVersionData => self::AWAITING,
            default => self::NONE,
        };
    }

    private function spanText(?EventSpanData $span, string $timezone): ?string
    {
        if (! $span instanceof EventSpanData) {
            return null;
        }

        return $span->label($timezone).', '.$span->firstStartsAt->setTimezone($timezone)->format('g:i A');
    }

    private function segmentUrl(Event $segment): ?string
    {
        $page = $this->getPageClass();

        if (! is_subclass_of($page, Page::class)) {
            return null;
        }

        $url = $page::getResource()::getUrl('view', ['record' => $segment]);

        return is_string($url) ? $url : null;
    }
}
