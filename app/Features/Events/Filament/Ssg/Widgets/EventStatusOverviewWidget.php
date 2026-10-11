<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Ssg\Widgets;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Filament\Ssg\Resources\EventResource;
use App\Features\Events\Filament\Support\DisplayTimezone;
use App\Features\Events\Filament\Support\EditionScope;
use App\Features\Events\Models\Event;
use App\Shared\Authorization\Actor;
use App\Shared\Filament\EditionLabel;
use App\Shared\Support\Clock;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

final class EventStatusOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['default' => 1, 'md' => 2, 'xl' => 4];

    private ?EditionData $edition = null;

    private bool $editionResolved = false;

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', Event::class);
    }

    protected function getHeading(): string
    {
        return EditionLabel::heading('Event status', $this->isRehearsal());
    }

    protected function getDescription(): string
    {
        return EditionLabel::description('Events of the current edition, their approved results and what is scheduled today.', $this->isRehearsal());
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $edition = $this->edition();

        if (! self::canView() || ! $edition instanceof EditionData) {
            return [
                Stat::make('Events', 0)
                    ->description('No current edition is selected')
                    ->descriptionIcon(Heroicon::OutlinedInformationCircle)
                    ->icon(Heroicon::OutlinedTrophy)
                    ->color('gray'),
            ];
        }

        $url = EventResource::canViewAny() ? EventResource::getUrl() : null;
        $events = $this->events($edition);
        $total = (clone $events)->count();
        $approved = (clone $events)
            ->where(fn (Builder $query): Builder => $query->whereNotNull('official_version_id')->orWhereNotNull('locked_at'))
            ->count();
        $locked = (clone $events)->whereNotNull('locked_at')->count();
        $today = $this->scheduledToday($events);

        return [
            Stat::make('Events', $total)
                ->description('In '.$edition->name)
                ->descriptionIcon(Heroicon::OutlinedTrophy)
                ->icon(Heroicon::OutlinedTrophy)
                ->color('primary')
                ->url($url),
            Stat::make('Results approved', $approved)
                ->description($total === 0 ? 'No events yet' : 'Of '.$total.' events')
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->url($url),
            Stat::make('Locked', $locked)
                ->description('Settings fixed by COA')
                ->descriptionIcon(Heroicon::OutlinedLockClosed)
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('gray')
                ->url($url),
            Stat::make('Scheduled today', $today)
                ->description($today === 0 ? 'Nothing on the schedule today' : 'With a session today')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color($today === 0 ? 'gray' : 'info')
                ->url($url),
        ];
    }

    /**
     * @return Builder<Event>
     */
    private function events(EditionData $edition): Builder
    {
        return Event::query()->where('edition_id', $edition->id);
    }

    /**
     * @param  Builder<Event>  $events
     */
    private function scheduledToday(Builder $events): int
    {
        $start = resolve(Clock::class)->now()->setTimezone(DisplayTimezone::name())->startOfDay();

        return (clone $events)
            ->whereHas('sessions', fn (Builder $sessions): Builder => $sessions->whereBetween('starts_at', [$start->utc(), $start->endOfDay()->utc()]))
            ->count();
    }

    private function isRehearsal(): bool
    {
        $edition = $this->edition();

        return $edition instanceof EditionData && $edition->isRehearsal();
    }

    private function edition(): ?EditionData
    {
        if (! $this->editionResolved) {
            $this->edition = EditionScope::current();
            $this->editionResolved = true;
        }

        return $this->edition;
    }
}
