<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Coa\Widgets;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\ReviewQueueFilter;
use App\Features\Verification\DTOs\ReviewQueueRowData;
use App\Features\Verification\Filament\Coa\Pages\ReviewQueuePage;
use App\Features\Verification\Filament\Support\PanelAccess;
use App\Features\Verification\Filament\Support\StateColors;
use App\Features\Verification\Filament\Support\ViewedEdition;
use App\Features\Verification\Models\Queries\ReviewQueue;
use App\Features\Verification\Support\QueueAge;
use App\Shared\Filament\EditionLabel;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class QueueOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '15s';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelAccess::allows('review');
    }

    protected function getHeading(): string
    {
        return EditionLabel::heading('Verification queue', ViewedEdition::isRehearsal());
    }

    protected function getDescription(): string
    {
        return 'What is waiting for COA review right now. Refreshes every 15 seconds.';
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $rows = self::canView() ? resolve(ReviewQueue::class)->rows(new ReviewQueueFilter) : [];
        $submitted = array_values(array_filter($rows, static fn (ReviewQueueRowData $row): bool => $row->state === VersionState::Submitted));
        $underReview = array_values(array_filter($rows, static fn (ReviewQueueRowData $row): bool => $row->state === VersionState::UnderReview));
        $oldest = $submitted[0] ?? null;
        $url = self::canView() ? ReviewQueuePage::getUrl() : null;
        $band = $oldest instanceof ReviewQueueRowData ? $oldest->ageBand : QueueAge::FRESH;

        return [
            Stat::make('Waiting', $this->countText(count($submitted)))
                ->description($submitted === [] ? 'Nothing is waiting for review' : 'Submitted, not opened yet')
                ->descriptionIcon($submitted === [] ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedInboxStack)
                ->color($submitted === [] ? 'success' : 'info')
                ->extraAttributes(['class' => 'tabular-nums'])
                ->url($url),
            Stat::make('Under review', $this->countText(count($underReview)))
                ->description($underReview === [] ? 'No claim is open' : 'Held by a COA member')
                ->descriptionIcon(Heroicon::OutlinedEye)
                ->color($underReview === [] ? 'gray' : 'warning')
                ->extraAttributes(['class' => 'tabular-nums'])
                ->url($url),
            Stat::make('Oldest waiting', $oldest instanceof ReviewQueueRowData ? $oldest->ageMinutes.' min' : 'None')
                ->description($oldest instanceof ReviewQueueRowData ? $oldest->eventName : 'The queue is empty')
                ->descriptionIcon(StateColors::ageBandIcon($band))
                ->color($this->ageColor($band))
                ->extraAttributes(['class' => $this->ageClass($band), 'data-age-band' => $this->ageColor($band)])
                ->url($url),
        ];
    }

    private function countText(int $count): string
    {
        return $count >= ReviewQueue::MAX_ROWS ? ReviewQueue::MAX_ROWS.'+' : (string) $count;
    }

    private function ageClass(string $band): string
    {
        return match ($band) {
            QueueAge::OVERDUE => 'tabular-nums ring-2 ring-danger-600 bg-danger-50 dark:ring-danger-400 dark:bg-danger-500/15',
            QueueAge::DUE => 'tabular-nums ring-1 ring-warning-500 dark:ring-warning-400',
            default => 'tabular-nums',
        };
    }

    private function ageColor(string $band): string
    {
        return match ($band) {
            QueueAge::OVERDUE => 'danger',
            QueueAge::DUE => 'warning',
            default => 'success',
        };
    }
}
