<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Awards\Widgets;

use App\Features\Standings\Models\Award;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Components\Widgets\ReadingRowsWidget;
use App\Filament\Organizer\Resources\Awards\AwardResource;
use App\Shared\Settings\BrandingLabel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class AwardWinnersWidget extends ReadingRowsWidget
{
    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return AwardResource::canViewAny();
    }

    protected function heading(): string
    {
        return 'Award winners';
    }

    protected function description(): string
    {
        return BrandingLabel::tabulator().' assigns the winners during the deliberation.';
    }

    protected function rows(): array
    {
        $active = $this->awards()->whereNull('archived_at')->count();
        $assigned = $this->awards()->whereNull('archived_at')->whereHas('activeWinner')->count();
        $archived = $this->awards()->whereNotNull('archived_at')->count();

        return [
            $this->row('No winner yet', $active - $assigned, 'Of '.$active.' active awards', Heroicon::OutlinedClock, 'warning'),
            $this->row('Assigned', $assigned, 'Winner recorded', Heroicon::OutlinedCheckCircle, 'success'),
            $this->row('Archived', $archived, 'Kept for the record, not awarded', Heroicon::OutlinedArchiveBox),
        ];
    }

    /**
     * @return Builder<Award>
     */
    private function awards(): Builder
    {
        return EditionScope::apply(Award::query());
    }
}
