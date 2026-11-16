<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Features\Reporting\Actions\ExportReportAction;
use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\DTOs\ReportDateRange;
use App\Features\Reporting\DTOs\ReportTable;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ActionFeedback;
use App\Filament\Components\Support\DisplayTimezone;
use App\Filament\Components\Support\TableReport;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Support\Clock;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ExportTableAction extends Action
{
    private const int DEFAULT_RANGE_DAYS = 7;

    private ReportKind $report = ReportKind::Teams;

    /**
     * @var (Closure(): bool)|null
     */
    private ?Closure $isProjected = null;

    /**
     * @var (Closure(Builder<Model>, ?ReportDateRange): void)|null
     */
    private ?Closure $scope = null;

    private ?Closure $source = null;

    /**
     * @var (Closure(): ?int)|null
     */
    private ?Closure $sourceEdition = null;

    public static function getDefaultName(): string
    {
        return 'export';
    }

    public static function allows(ReportKind $kind): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('export', [ReportTable::class, $kind]);
    }

    public function report(ReportKind $kind): static
    {
        $this->report = $kind;

        return $this;
    }

    /**
     * @param  Closure(): bool  $isProjected
     */
    public function projected(Closure $isProjected): static
    {
        $this->isProjected = $isProjected;

        return $this;
    }

    /**
     * @param  Closure(Builder<Model>, ?ReportDateRange): void  $scope
     */
    public function scopeQueryUsing(Closure $scope): static
    {
        $this->scope = $scope;

        return $this;
    }

    /**
     * @param  Closure(): ?int  $sourceEdition
     */
    public function edition(Closure $sourceEdition): static
    {
        $this->sourceEdition = $sourceEdition;

        return $this;
    }

    public function source(Closure $source): static
    {
        $this->source = $source;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Export')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (): bool => self::allows($this->report))
            ->modalHeading(fn (): string => 'Export '.mb_strtolower($this->report->title()))
            ->modalDescription('The file holds what this screen shows now, with its filters, search and sort. Projected and rehearsal data is marked as such. The export is recorded in the audit log.')
            ->modalIcon(Heroicon::OutlinedArrowDownTray)
            ->modalSubmitActionLabel('Download')
            ->modalWidth('md')
            ->schema(fn (): array => $this->fields())
            ->action(fn (array $data, mixed $livewire, ExportReportAction $export): BinaryFileResponse => $this->download($data, $livewire, $export));
    }

    /**
     * @return list<ToggleButtons|DatePicker>
     */
    private function fields(): array
    {
        $fields = [
            ToggleButtons::make('format')
                ->label('Format')
                ->options(array_column(array_map(static fn (ReportFormat $format): array => [$format->value, $format->label()], ReportFormat::cases()), 1, 0))
                ->default(ReportFormat::Pdf->value)
                ->inline()
                ->required(),
        ];

        if (! $this->report->needsDateRange()) {
            return $fields;
        }

        $today = resolve(Clock::class)->now()->setTimezone(DisplayTimezone::name());

        return [
            ...$fields,
            DatePicker::make('from')->label('From')->required()->default($today->subDays(self::DEFAULT_RANGE_DAYS - 1)->toDateString())->maxDate($today->toDateString()),
            DatePicker::make('to')->label('To')->required()->default($today->toDateString())->maxDate($today->toDateString())->afterOrEqual('from'),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function download(array $data, mixed $livewire, ExportReportAction $export): BinaryFileResponse
    {
        try {
            return $export->execute(PanelActor::current(), $this->exportData($data, $livewire));
        } catch (ProblemException $problemException) {
            ActionFeedback::halt($problemException);
        }
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function exportData(array $data, mixed $livewire): ExportReportData
    {
        $format = ReportFormat::fromInput($data['format'] ?? null);

        if ($this->source instanceof Closure) {
            $data = $this->evaluate($this->source, ['format' => $format]);
            abort_unless($data instanceof ExportReportData, 404);

            return $data;
        }

        abort_unless($livewire instanceof HasTable, 404);

        return TableReport::data(
            livewire: $livewire,
            kind: $this->report,
            format: $format,
            isProjected: $this->isProjected instanceof Closure && ($this->isProjected)(),
            dateRange: $this->report->needsDateRange() ? ReportDateRange::fromInput($data['from'] ?? null, $data['to'] ?? null, DisplayTimezone::name()) : null,
            scope: $this->scope,
            sourceEditionId: $this->sourceEdition instanceof Closure ? ($this->sourceEdition)() : null,
        );
    }
}
