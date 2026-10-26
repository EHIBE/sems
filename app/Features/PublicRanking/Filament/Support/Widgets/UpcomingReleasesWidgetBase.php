<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Filament\Support\Widgets;

use App\Features\PublicRanking\DTOs\ReleaseOverviewData;
use App\Features\PublicRanking\DTOs\UpcomingReleaseData;
use App\Features\PublicRanking\Filament\Support\ReleaseWidgetAccess;
use App\Features\PublicRanking\Models\Queries\ReleaseOverviewQuery;
use App\Features\PublicRanking\Support\PublicSnapshotSettings;
use App\Shared\Filament\EditionLabel;
use Filament\Actions\Action;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;

abstract class UpcomingReleasesWidgetBase extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    private ReleaseOverviewQuery $overview;

    private PublicSnapshotSettings $settings;

    private ?ReleaseOverviewData $loaded = null;

    private bool $hasLoaded = false;

    public static function canView(): bool
    {
        return ReleaseWidgetAccess::allows('viewUpcomingReleases');
    }

    public function boot(ReleaseOverviewQuery $overview, PublicSnapshotSettings $settings): void
    {
        $this->overview = $overview;
        $this->settings = $settings;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn (): string => EditionLabel::heading('Upcoming releases', $this->isRehearsal()))
            ->description('Approved final rankings waiting for the public release.')
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('event')
                    ->label('Event')
                    ->weight(FontWeight::Bold)
                    ->icon(Heroicon::OutlinedTrophy)
                    ->description(static fn (mixed $record): string => self::cell($record, 'category')),
                TextColumn::make('release_at')
                    ->label('Release time')
                    ->icon(Heroicon::OutlinedClock)
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->tooltip('Shown in Asia/Manila time'),
                TextColumn::make('countdown')
                    ->label('Countdown')
                    ->badge()
                    ->color(static fn (mixed $record): string => self::cell($record, 'due') === '1' ? 'warning' : 'info')
                    ->icon(static fn (mixed $record): Heroicon => self::cell($record, 'due') === '1' ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedClock)
                    ->wrap(),
            ])
            ->headerActions([
                Action::make('openPublicPage')
                    ->label('Open public ranking page')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (): string => route('home'), shouldOpenInNewTab: true),
            ])
            ->defaultSort('release_at')
            ->emptyState(static fn (Table $table): View => view('filament.widgets.table-empty-state', [
                'icon' => $table->getEmptyStateIcon(),
                'heading' => $table->getEmptyStateHeading(),
                'description' => $table->getEmptyStateDescription(),
            ]))
            ->paginated(false)
            ->emptyStateIcon(fn (): Heroicon => $this->isRehearsal() ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading(fn (): string => $this->emptyHeading())
            ->emptyStateDescription(fn (): string => $this->emptyDescription());
    }

    private function read(): ?ReleaseOverviewData
    {
        if (! $this->hasLoaded) {
            $this->loaded = ReleaseWidgetAccess::allows('viewUpcomingReleases') ? $this->overview->current() : null;
            $this->hasLoaded = true;
        }

        return $this->loaded;
    }

    private function isRehearsal(): bool
    {
        $overview = $this->read();

        return $overview instanceof ReleaseOverviewData && $overview->isRehearsal;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function rows(): array
    {
        $overview = $this->read();

        if (! $overview instanceof ReleaseOverviewData || $overview->isRehearsal) {
            return [];
        }

        $rows = [];

        foreach ($overview->waiting as $release) {
            $rows[$release->eventId] = $this->row($release, $overview);
        }

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    private function row(UpcomingReleaseData $release, ReleaseOverviewData $overview): array
    {
        return [
            'event' => $release->eventName,
            'category' => $release->corrected ? $release->categoryName.' (correction)' : $release->categoryName,
            'release_at' => $release->releaseAt->setTimezone($this->settings->timezone)->format('j M Y, H:i'),
            'countdown' => $release->countdown($overview->asOf),
            'due' => $release->isDue($overview->asOf) ? '1' : '0',
        ];
    }

    private function emptyHeading(): string
    {
        $overview = $this->read();

        return match (true) {
            ! $overview instanceof ReleaseOverviewData => 'No current edition',
            $overview->isRehearsal => 'Rehearsal editions are not published',
            default => 'Nothing is waiting for release',
        };
    }

    private function emptyDescription(): string
    {
        $overview = $this->read();

        return match (true) {
            ! $overview instanceof ReleaseOverviewData => 'Releases appear here once an edition is current.',
            $overview->isRehearsal => 'A rehearsal never reaches the public ranking page, so no result waits for release.',
            default => 'An approved final ranking is listed here until the release run publishes it.',
        };
    }

    private static function cell(mixed $record, string $key): string
    {
        if (! is_array($record)) {
            return '';
        }

        $value = $record[$key] ?? '';

        return is_string($value) ? $value : '';
    }
}
