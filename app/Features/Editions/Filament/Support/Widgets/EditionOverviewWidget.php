<?php

declare(strict_types=1);

namespace App\Features\Editions\Filament\Support\Widgets;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Models\Edition;
use App\Shared\Authorization\Actor;
use App\Shared\Filament\EditionLabel;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

abstract class EditionOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['default' => 1, 'md' => 3];

    private ?EditionData $edition = null;

    private bool $resolved = false;

    private CurrentEdition $editions;

    public static function canView(): bool
    {
        return self::allowed();
    }

    public function boot(CurrentEdition $editions): void
    {
        $this->editions = $editions;
        $this->resolved = false;
    }

    protected function editionUrl(): ?string
    {
        return null;
    }

    protected function getHeading(): ?string
    {
        return EditionLabel::heading('Current edition', $this->currentEdition()?->isRehearsal() === true);
    }

    protected function getDescription(): ?string
    {
        return EditionLabel::description(
            'The edition this panel is working on, with its status, dates and release delay.',
            $this->currentEdition()?->isRehearsal() === true,
        );
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        if (! self::allowed()) {
            return [];
        }

        $edition = $this->currentEdition();

        if (! $edition instanceof EditionData) {
            return [
                Stat::make('Current edition', 'None')
                    ->description('Create and activate an edition first')
                    ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                    ->icon(Heroicon::OutlinedFlag)
                    ->color('warning')
                    ->url($this->editionUrl()),
                $this->rehearsalStat(),
            ];
        }

        return [
            Stat::make('Edition', $edition->name)
                ->description('Year '.$edition->year)
                ->descriptionIcon(Heroicon::OutlinedCalendar)
                ->icon(Heroicon::OutlinedFlag)
                ->url($this->editionUrl()),
            Stat::make('Status', $edition->status->getLabel())
                ->description($this->statusDescription($edition))
                ->descriptionIcon($edition->status->getIcon())
                ->color($edition->status->getColor()),
            Stat::make('Type', $edition->kind->getLabel())
                ->description($edition->isRehearsal() ? 'Training data, never published' : 'Results can reach the public page')
                ->descriptionIcon($edition->kind->getIcon())
                ->color($edition->kind->getColor()),
            Stat::make('Dates', $edition->startsOn->format('d M').' to '.$edition->endsOn->format('d M Y'))
                ->description('First and last day')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays),
            Stat::make('Release delay', $edition->releaseDelayMinutes.' min')
                ->description('Wait before verified results are published')
                ->descriptionIcon(Heroicon::OutlinedClock),
            $this->rehearsalStat(),
        ];
    }

    private function rehearsalStat(): Stat
    {
        $exists = $this->rehearsalExists();

        return Stat::make('Rehearsal edition', $exists ? 'Exists' : 'None')
            ->description($exists ? 'Available for training' : 'Create one to train with fake data')
            ->descriptionIcon(Heroicon::OutlinedBeaker)
            ->color($exists ? 'warning' : 'gray');
    }

    private function statusDescription(EditionData $edition): string
    {
        return match ($edition->status) {
            EditionStatus::Draft => 'Not running yet',
            EditionStatus::Active => 'Running now',
            EditionStatus::Closed => 'Finished, standings stay visible',
        };
    }

    private function rehearsalExists(): bool
    {
        return array_any($this->editions->all(), fn (EditionData $edition): bool => $edition->kind === EditionKind::Rehearsal);
    }

    private function currentEdition(): ?EditionData
    {
        if (! $this->resolved) {
            $this->edition = self::allowed() ? $this->editions->resolve() : null;
            $this->resolved = true;
        }

        return $this->edition;
    }

    private static function allowed(): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows('viewAny', Edition::class);
    }
}
