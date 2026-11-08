<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Widgets;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Models\Event;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Components\Support\DisplayTimezone;
use App\Filament\Organizer\Resources\Events\EventResource;
use App\Shared\Authorization\Actor;
use App\Shared\Settings\BrandingLabel;
use App\Shared\Support\Clock;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * @phpstan-type ReadingRow array{label: string, value: string, detail: string, tone: ?string, icon: Heroicon, url: ?string, loud: bool, attributes: array<string, string>}
 */
final class EventStatusOverviewWidget extends Widget
{
    protected static ?int $sort = 10;

    protected ?string $pollingInterval = null;

    protected string $view = 'filament.widgets.reading-rows';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', Event::class);
    }

    /**
     * @return array{heading: string, description: string, pollingInterval: ?string, rows: list<ReadingRow>}
     */
    protected function getViewData(): array
    {
        return [
            'heading' => 'Event status',
            'description' => "Today's schedule and the events of the current edition.",
            'pollingInterval' => $this->pollingInterval,
            'rows' => $this->rows(),
        ];
    }

    /**
     * @return list<ReadingRow>
     */
    private function rows(): array
    {
        $edition = EditionScope::current();

        if (! self::canView() || ! $edition instanceof EditionData) {
            return [$this->row('Events', '0', 'No current edition is selected', Heroicon::OutlinedInformationCircle, null)];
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
            $this->row('Scheduled today', (string) $today, $today === 0 ? 'Nothing on the schedule today' : 'Events with a session today', Heroicon::OutlinedCalendarDays, $url, $today === 0 ? null : 'info'),
            $this->row('Events', (string) $total, 'In '.$edition->name, Heroicon::OutlinedTrophy, $url),
            $this->row('Results approved', (string) $approved, $total === 0 ? 'No events yet' : 'Of '.$total.' events', Heroicon::OutlinedCheckBadge, $url),
            $this->row('Locked', (string) $locked, 'Settings fixed by '.BrandingLabel::tabulator(), Heroicon::OutlinedLockClosed, $url),
        ];
    }

    /**
     * @return ReadingRow
     */
    private function row(string $label, string $value, string $detail, Heroicon $icon, ?string $url, ?string $tone = null): array
    {
        return ['label' => $label, 'value' => $value, 'detail' => $detail, 'tone' => $tone, 'icon' => $icon, 'url' => $url, 'loud' => false, 'attributes' => []];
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
}
