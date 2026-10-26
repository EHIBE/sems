<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Tvp\Widgets;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Filament\Support\ResultLabels;
use App\Features\Submissions\Filament\Support\ResultListingContext;
use App\Features\Submissions\Filament\Support\ResultsWidgetAccess;
use App\Features\Submissions\Filament\Tvp\Resources\ResultFeedResource;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Support\DisplayTime;
use App\Features\Submissions\Support\SummaryTag;
use App\Shared\Filament\EditionLabel;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

final class RecentResultsWidget extends TableWidget
{
    private const int LIMIT = 8;

    protected static ?int $sort = 50;

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 2, 'xl' => 3, '2xl' => 2];

    public static function canView(): bool
    {
        return ResultsWidgetAccess::allows();
    }

    public function table(Table $table): Table
    {
        $rehearsal = self::canView() && resolve(ResultListingContext::class)->editionIsRehearsal();

        return $table
            ->query(fn (): Builder => $this->recentQuery())
            ->heading(EditionLabel::heading('Recently approved results', $rehearsal))
            ->description('The latest verified results of the current edition, newest first.')
            ->columns([
                TextColumn::make('event_name')
                    ->label('Event')
                    ->description(fn (ResultVersion $record, ResultListingContext $context): string => $context->scopeLabel($record->event_id, $record->round_id))
                    ->state(fn (ResultVersion $record, ResultListingContext $context): string => $context->eventName($record->event_id)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (ResultVersion $record): string => $this->tag($record)?->label() ?? '')
                    ->color(fn (ResultVersion $record): string => $this->tagColor($record))
                    ->icon(fn (ResultVersion $record): Heroicon => $record->corrected ? Heroicon::OutlinedPencilSquare : Heroicon::OutlinedCheckCircle),
                TextColumn::make('approved_at')
                    ->label('Approved ('.DisplayTime::timezone().')')
                    ->dateTime('D j M, H:i', DisplayTime::timezone())
                    ->extraAttributes(['class' => 'tabular-nums']),
            ])
            ->headerActions([
                Action::make('openFeed')
                    ->label('Open the live feed')
                    ->icon(Heroicon::OutlinedSignal)
                    ->url(fn (): string => ResultFeedResource::getUrl())
                    ->visible(fn (): bool => ResultFeedResource::canViewAny()),
            ])
            ->emptyState(static fn (Table $table): View => view('filament.widgets.table-empty-state', [
                'icon' => $table->getEmptyStateIcon(),
                'heading' => $table->getEmptyStateHeading(),
                'description' => $table->getEmptyStateDescription(),
            ]))
            ->paginated(false)
            ->emptyStateHeading('No approved results yet')
            ->emptyStateDescription('Results appear here as soon as COA approves them.')
            ->emptyStateIcon(Heroicon::OutlinedTrophy);
    }

    /**
     * @return Builder<ResultVersion>
     */
    private function recentQuery(): Builder
    {
        if (! self::canView()) {
            return ResultVersion::query()->whereKey([]);
        }

        return ResultVersion::query()
            ->whereIn('event_id', resolve(ResultListingContext::class)->eventIds())
            ->whereIn('state', [VersionState::Approved->value, VersionState::Locked->value])
            ->whereNotNull('approved_at')
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT);
    }

    private function tag(ResultVersion $record): ?SummaryTag
    {
        return SummaryTag::of($record->state, $record->corrected);
    }

    private function tagColor(ResultVersion $record): string
    {
        $tag = $this->tag($record);

        return $tag instanceof SummaryTag ? ResultLabels::tagColor($tag) : 'gray';
    }
}
