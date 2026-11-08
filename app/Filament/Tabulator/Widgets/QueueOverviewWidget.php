<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Widgets;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\ReviewQueueFilter;
use App\Features\Verification\DTOs\ReviewQueueRowData;
use App\Features\Verification\Models\Queries\ReviewQueue;
use App\Features\Verification\Support\QueueAge;
use App\Filament\Components\Concerns\PanelAccess;
use App\Filament\Components\Labels\StateColors;
use App\Filament\Tabulator\Pages\ReviewQueuePage;
use App\Shared\Authorization\Role;
use App\Shared\Settings\BrandingLabel;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * @phpstan-type ReadingRow array{label: string, value: string, detail: string, tone: ?string, icon: Heroicon, url: ?string, loud: bool, attributes: array<string, string>}
 */
final class QueueOverviewWidget extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '15s';

    protected string $view = 'filament.widgets.reading-rows';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelAccess::allows('review');
    }

    /**
     * @return array{heading: string, description: string, pollingInterval: ?string, rows: list<ReadingRow>}
     */
    protected function getViewData(): array
    {
        return [
            'heading' => 'Verification queue',
            'description' => 'What is waiting for '.BrandingLabel::tabulator().' review right now. Refreshes every 15 seconds.',
            'pollingInterval' => $this->pollingInterval,
            'rows' => $this->rows(),
        ];
    }

    /**
     * @return list<ReadingRow>
     */
    private function rows(): array
    {
        $rows = self::canView() ? resolve(ReviewQueue::class)->rows(new ReviewQueueFilter) : [];
        $submitted = array_values(array_filter($rows, static fn (ReviewQueueRowData $row): bool => $row->state === VersionState::Submitted));
        $underReview = array_values(array_filter($rows, static fn (ReviewQueueRowData $row): bool => $row->state === VersionState::UnderReview));
        $oldest = $submitted[0] ?? null;
        $url = self::canView() ? ReviewQueuePage::getUrl() : null;
        $band = $oldest instanceof ReviewQueueRowData ? $oldest->ageBand : QueueAge::FRESH;

        return [
            [
                'label' => 'Oldest waiting',
                'value' => $oldest instanceof ReviewQueueRowData ? $oldest->ageMinutes.' min' : 'None',
                'detail' => $oldest instanceof ReviewQueueRowData ? $oldest->eventName : 'The queue is empty',
                'tone' => $this->ageColor($band),
                'icon' => StateColors::ageBandIcon($band),
                'url' => $url,
                'loud' => $band === QueueAge::OVERDUE,
                'attributes' => ['data-age-band' => $this->ageColor($band)],
            ],
            [
                'label' => 'Waiting',
                'value' => $this->countText(count($submitted)),
                'detail' => $submitted === [] ? 'Nothing is waiting for review' : 'Submitted, not opened yet',
                'tone' => $submitted === [] ? 'success' : 'info',
                'icon' => $submitted === [] ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedInboxStack,
                'url' => $url,
                'loud' => false,
                'attributes' => [],
            ],
            [
                'label' => 'Under review',
                'value' => $this->countText(count($underReview)),
                'detail' => $underReview === [] ? 'No claim is open' : 'Held by a '.BrandingLabel::role(Role::Tabulator),
                'tone' => $underReview === [] ? null : 'warning',
                'icon' => Heroicon::OutlinedEye,
                'url' => $url,
                'loud' => false,
                'attributes' => [],
            ],
        ];
    }

    private function countText(int $count): string
    {
        return $count >= ReviewQueue::MAX_ROWS ? ReviewQueue::MAX_ROWS.'+' : (string) $count;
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
