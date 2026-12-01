<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Rounds\Widgets;

use App\Features\Scoring\Models\Round;
use App\Filament\Components\Queries\CurrentEditionEvents;
use App\Filament\Components\Widgets\ReadingRowsWidget;
use App\Filament\Organizer\Resources\Rounds\RoundResource;
use App\Shared\Support\Clock;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class RoundScheduleWidget extends ReadingRowsWidget
{
    public static function canView(): bool
    {
        return RoundResource::canViewAny();
    }

    protected function heading(): string
    {
        return 'Rounds today';
    }

    protected function description(): string
    {
        return 'The schedule of the current edition in Manila time. Day points and the end-of-day curtain read these times.';
    }

    protected function rows(): array
    {
        [$start, $end] = $this->today();
        $now = resolve(Clock::class)->now();

        $today = $this->rounds()->whereBetween('starts_at', [$start, $end])->count();
        $running = $this->rounds()
            ->where('starts_at', '<=', $now)
            ->where(fn (Builder $query): Builder => $query->where('ends_at', '>', $now)->orWhere(fn (Builder $open): Builder => $open->whereNull('ends_at')->where('starts_at', '>=', $start)))
            ->count();
        $missingEnd = $this->rounds()->whereNotNull('starts_at')->whereNull('ends_at')->count();

        return [
            $this->row('Scheduled today', $today, $today === 0 ? 'No round starts today' : 'Rounds that start today', Heroicon::OutlinedCalendarDays, 'info'),
            $this->row('Running now', $running, 'Started and not yet at their end time', Heroicon::OutlinedPlayCircle, 'success'),
            $this->row('Missing an end time', $missingEnd, $missingEnd === 0 ? 'Every scheduled round has an end time' : 'The day closes on the start time instead. Add an end time', Heroicon::OutlinedExclamationTriangle, 'warning'),
        ];
    }

    /**
     * @return Builder<Round>
     */
    private function rounds(): Builder
    {
        return Round::query()->whereIn('event_id', resolve(CurrentEditionEvents::class)->ids());
    }
}
