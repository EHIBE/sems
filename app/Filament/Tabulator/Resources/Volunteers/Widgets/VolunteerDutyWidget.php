<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Volunteers\Widgets;

use App\Features\Accounts\Models\User;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Scoring\Models\Round;
use App\Filament\Components\Queries\CurrentEditionEvents;
use App\Filament\Components\Widgets\ReadingRowsWidget;
use App\Filament\Tabulator\Resources\Volunteers\VolunteerResource;
use App\Shared\Authorization\Role;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class VolunteerDutyWidget extends ReadingRowsWidget
{
    public static function canView(): bool
    {
        return VolunteerResource::canViewAny();
    }

    protected function heading(): string
    {
        return 'Volunteers today';
    }

    protected function description(): string
    {
        return 'Active volunteers with a round or a whole-event assignment that starts today, Manila time.';
    }

    protected function rows(): array
    {
        $today = $this->today();
        $eventIds = resolve(CurrentEditionEvents::class)->ids();
        $active = User::query()->where('role', Role::Volunteer)->where('active', true)->pluck('id')->all();
        $roundsToday = Round::query()->whereIn('event_id', $eventIds)->whereBetween('starts_at', $today)->get(['id', 'event_id']);
        $eventsToday = EventSession::query()->whereIn('event_id', $eventIds)->whereBetween('starts_at', $today)->pluck('event_id')
            ->merge($roundsToday->pluck('event_id'))
            ->unique()
            ->values()
            ->all();

        $onDuty = VolunteerAssignment::query()
            ->whereIn('user_id', $active)
            ->where(fn (Builder $query): Builder => $query
                ->whereIn('round_id', $roundsToday->pluck('id')->all())
                ->orWhere(fn (Builder $whole): Builder => $whole->whereNull('round_id')->whereIn('event_id', $eventsToday)))
            ->distinct()
            ->count('user_id');

        return [
            $this->row('On duty today', $onDuty, 'Of '.count($active).' active volunteers', Heroicon::OutlinedUserGroup, 'info'),
            $this->row('Not assigned today', count($active) - $onDuty, $eventsToday === [] ? 'Nothing is scheduled today' : 'Free to cover a venue', Heroicon::OutlinedUser, 'warning'),
        ];
    }
}
