<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Coa\Widgets;

use App\Features\Verification\DTOs\ActivityRowData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Filament\Coa\Pages\ReviewPage;
use App\Features\Verification\Filament\Support\DisplayTimezone;
use App\Features\Verification\Filament\Support\PanelAccess;
use App\Features\Verification\Filament\Support\ViewedEdition;
use App\Features\Verification\Models\Queries\ActivityFeed;
use App\Shared\Filament\EditionLabel;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;

final class RecentDecisionsWidget extends TableWidget
{
    private const int LIMIT = 8;

    protected static ?int $sort = 20;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelAccess::allows('review');
    }

    public function table(Table $table): Table
    {
        $rehearsal = ViewedEdition::isRehearsal();

        return $table
            ->heading(EditionLabel::heading('Recent decisions', $rehearsal))
            ->description('The '.self::LIMIT.' latest decisions and notes of COA. Select one to open its result.')
            ->records(fn (): array => $this->records())
            ->columns([
                TextColumn::make('event')
                    ->label('Event')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => $this->text($record, 'result')),
                TextColumn::make('decision')
                    ->label('Decision')
                    ->badge()
                    ->icon(fn (mixed $record): ?Heroicon => VerificationDecision::tryFrom($this->text($record, 'decision_value'))?->getIcon())
                    ->color(fn (mixed $record): string => VerificationDecision::tryFrom($this->text($record, 'decision_value'))?->colorName() ?? 'gray'),
                TextColumn::make('when')
                    ->label('When ('.DisplayTimezone::name().')')
                    ->extraAttributes(['class' => 'tabular-nums']),
            ])
            ->recordUrl(fn (mixed $record): ?string => $this->urlOf($record))
            ->emptyState(static fn (Table $table): View => view('filament.widgets.table-empty-state', [
                'icon' => $table->getEmptyStateIcon(),
                'heading' => $table->getEmptyStateHeading(),
                'description' => $table->getEmptyStateDescription(),
            ]))
            ->paginated(false)
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentCheck)
            ->emptyStateHeading('No decisions yet')
            ->emptyStateDescription('Decisions appear here as soon as COA opens, approves or rejects a result.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function records(): array
    {
        if (! self::canView()) {
            return [];
        }

        $records = [];

        foreach (resolve(ActivityFeed::class)->page(1, self::LIMIT, false)->items() as $row) {
            $records[$row->decisionId] = $this->record($row);
        }

        return $records;
    }

    /**
     * @return array<string, mixed>
     */
    private function record(ActivityRowData $row): array
    {
        return [
            'version_id' => $row->resultVersionId,
            'event' => $row->eventName,
            'result' => $row->scopeLabel.', version '.$row->versionNumber,
            'decision' => $row->decision->getLabel(),
            'decision_value' => $row->decision->value,
            'when' => DisplayTimezone::format($row->decidedAt, 'j M H:i'),
        ];
    }

    private function text(mixed $record, string $key): string
    {
        $value = is_array($record) ? ($record[$key] ?? null) : null;

        return is_string($value) ? $value : '';
    }

    private function urlOf(mixed $record): ?string
    {
        $versionId = is_array($record) ? ($record['version_id'] ?? null) : null;

        return self::canView() && is_int($versionId) ? ReviewPage::getUrl(['version' => $versionId]) : null;
    }
}
