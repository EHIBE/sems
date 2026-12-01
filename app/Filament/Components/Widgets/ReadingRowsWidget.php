<?php

declare(strict_types=1);

namespace App\Filament\Components\Widgets;

use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * @phpstan-type ReadingRow array{label: string, value: string, detail: string, tone: ?string, icon: Heroicon, url: ?string, loud: bool, attributes: array<string, string>}
 */
abstract class ReadingRowsWidget extends Widget
{
    protected ?string $pollingInterval = '30s';

    protected string $view = 'filament.widgets.reading-rows';

    protected int|string|array $columnSpan = 'full';

    abstract protected function heading(): string;

    abstract protected function description(): string;

    /**
     * @return list<ReadingRow>
     */
    abstract protected function rows(): array;

    /**
     * @return array{heading: string, description: string, pollingInterval: ?string, rows: list<ReadingRow>}
     */
    protected function getViewData(): array
    {
        return [
            'heading' => $this->heading(),
            'description' => $this->description(),
            'pollingInterval' => $this->pollingInterval,
            'rows' => static::canView() ? $this->rows() : [],
        ];
    }

    /**
     * @return ReadingRow
     */
    protected function row(string $label, int $count, string $detail, Heroicon $icon, ?string $tone = null): array
    {
        return ['label' => $label, 'value' => (string) $count, 'detail' => $detail, 'tone' => $count === 0 ? null : $tone, 'icon' => $icon, 'url' => null, 'loud' => false, 'attributes' => []];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable} The Manila day around now, in UTC
     */
    protected function today(): array
    {
        $start = resolve(Clock::class)->now()->setTimezone(DisplayTimezone::name())->startOfDay();

        return [$start->utc(), $start->endOfDay()->utc()];
    }
}
