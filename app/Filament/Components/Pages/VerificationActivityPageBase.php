<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Verification\DTOs\ActivityRowData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Queries\ActivityFeed;
use App\Features\Verification\Models\Queries\Decisions;
use App\Features\Verification\Support\Labels;
use App\Filament\Components\Concerns\PanelAccess;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Settings\BrandingLabel;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use UnitEnum;

abstract class VerificationActivityPageBase extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Verification;

    protected static ?string $slug = 'tabulator-activity';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return PanelAccess::allows('viewAny');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function getNavigationLabel(): string
    {
        return BrandingLabel::tabulator().' activity';
    }

    public function getTitle(): string
    {
        return BrandingLabel::tabulator().' activity';
    }

    public function getSubheading(): ?string
    {
        return 'Every decision and note '.BrandingLabel::tabulator().' recorded in this edition, newest first. Read-only.';
    }

    public function content(Schema $schema): Schema
    {
        if (resolve(CurrentEdition::class)->resolve() === null) {
            return $schema->components([
                Callout::make('There is no active or selected edition')
                    ->description('Create and activate an edition first.')
                    ->warning(),
            ]);
        }

        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (?array $filters, int|string $page, int|string $recordsPerPage): LengthAwarePaginator => $this->page($filters, $page, $recordsPerPage))
            ->columns([
                TextColumn::make('when')
                    ->label('When ('.DisplayTimezone::name().')')
                    ->icon(Heroicon::OutlinedClock)
                    ->iconColor('gray'),
                TextColumn::make('event')
                    ->label('Event')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => is_array($record) && is_string($record['result'] ?? null) ? $record['result'] : ''),
                TextColumn::make('decision')
                    ->label('Decision')
                    ->badge()
                    ->icon(fn (mixed $record): ?Heroicon => is_array($record) && is_string($record['decision_value'] ?? null) ? VerificationDecision::tryFrom($record['decision_value'])?->getIcon() : null)
                    ->color(fn (mixed $record): string => is_array($record) && is_string($record['decision_color'] ?? null) ? $record['decision_color'] : 'gray'),
                TextColumn::make('by')
                    ->label('By')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->iconColor('gray')
                    ->toggleable()
                    ->visibleFrom('md'),
                TextColumn::make('detail')
                    ->label('Reason or note')
                    ->placeholder('No reason or note')
                    ->wrap()
                    ->toggleable()
                    ->visibleFrom('md'),
            ])
            ->filters($this->decisionKinds() === [] ? [
                SelectFilter::make('kind')
                    ->label('Show')
                    ->options(['notes' => BrandingLabel::tabulator().' notes only'])
                    ->placeholder('Every decision'),
            ] : [])
            ->defaultPaginationPageOption(Decisions::DEFAULT_PER_PAGE)
            ->paginationPageOptions([Decisions::DEFAULT_PER_PAGE, 50, Decisions::MAX_PER_PAGE])
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentCheck)
            ->emptyStateHeading('No '.BrandingLabel::tabulator().' decisions yet')
            ->emptyStateDescription('Decisions and notes appear here as '.BrandingLabel::tabulator().' reviews results.');
    }

    /**
     * @return list<VerificationDecision> The kinds of decision this panel may read, every kind when empty
     */
    protected function decisionKinds(): array
    {
        return [];
    }

    /**
     * @param  array<mixed, mixed>|null  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function page(?array $filters, int|string $page, int|string $recordsPerPage): LengthAwarePaginator
    {
        $kind = is_array($filters['kind'] ?? null) ? ($filters['kind']['value'] ?? null) : null;
        $feed = resolve(ActivityFeed::class)->page(
            is_numeric($page) ? (int) $page : 1,
            is_numeric($recordsPerPage) ? (int) $recordsPerPage : Decisions::DEFAULT_PER_PAGE,
            $this->decisionKinds() === [] && $kind === 'notes' ? [VerificationDecision::Note] : $this->decisionKinds(),
        );

        $records = [];

        foreach ($feed->items() as $row) {
            $records[$row->decisionId] = $this->record($row);
        }

        return new LengthAwarePaginator($records, $feed->total(), $feed->perPage(), $feed->currentPage());
    }

    /**
     * @return array<string, mixed>
     */
    private function record(ActivityRowData $row): array
    {
        return [
            'when' => DisplayTimezone::format($row->decidedAt),
            'event' => $row->eventName,
            'result' => $row->scopeLabel.', version '.$row->versionNumber,
            'decision' => Labels::decision($row->decision),
            'decision_value' => $row->decision->value,
            'decision_color' => Labels::decisionColor($row->decision),
            'by' => $row->decidedBy,
            'detail' => $row->reason,
        ];
    }
}
