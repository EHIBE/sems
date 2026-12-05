<?php

declare(strict_types=1);

namespace App\Features\Reporting\Actions;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\DTOs\ReportDateRange;
use App\Features\Reporting\DTOs\ReportTable;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Reporting\Enums\ReportOrientation;
use App\Features\Reporting\Exceptions\ExportRateLimitedException;
use App\Features\Reporting\Exceptions\InvalidExportException;
use App\Features\Reporting\Policies\ReportingAccess;
use App\Features\Reporting\Support\CsvReportWriter;
use App\Features\Reporting\Support\JsonReportWriter;
use App\Features\Reporting\Support\PdfReportWriter;
use App\Features\Reporting\Support\ReportAuthorizer;
use App\Features\Reporting\Support\ReportFileName;
use App\Features\Reporting\Support\ReportWriter;
use App\Features\Reporting\Support\XlsxReportWriter;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Authorization\Role;
use App\Shared\Http\RateLimiters;
use App\Shared\Settings\Branding;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Throwable;

#[RequiresAbility(ReportingAccess::EXPORT_ABILITY)]
final readonly class ExportReportAction
{
    public const int EXPORTS_PER_MINUTE = 10;

    private const int RATE_WINDOW_SECONDS = 60;

    private const string DEFAULT_ACCENT = '#0b5d33';

    private const string HEX_COLOUR = '/^#[0-9a-fA-F]{6}$/';

    public function __construct(
        private ReportAuthorizer $authorizer,
        private CurrentEdition $editions,
        private RateLimiter $limiter,
        private AuditRecorder $audit,
        private Branding $branding,
        private Clock $clock,
        private CsvReportWriter $csv,
        private XlsxReportWriter $xlsx,
        private PdfReportWriter $pdf,
        private JsonReportWriter $json,
        private string $timezone = 'Asia/Manila',
    ) {}

    public function execute(ActorData $actor, ExportReportData $data): BinaryFileResponse
    {
        $edition = $this->editions->resolve();

        $this->authorizer->authorizeExport($actor, $data->kind, $edition?->id);
        $this->authorizer->authorizeEdition($actor, $data->kind, $data->sourceEditionId, $edition?->id);
        $this->guardRowCount($data);
        $this->throttle($actor, $data, $edition);

        $generatedAt = $this->clock->now();
        $path = $this->temporaryPath();

        try {
            $rows = $this->writer($data->format)->write($this->table($actor, $data, $edition, $generatedAt), $path);
            $this->record($actor, $data, $edition, $rows);
        } catch (Throwable $throwable) {
            $this->discard($path);

            throw $throwable;
        }

        return $this->download($path, $data, $edition, $generatedAt);
    }

    private function guardRowCount(ExportReportData $data): void
    {
        $cap = $data->kind->rowCap($data->format);

        if ($data->rowCount > $cap) {
            throw InvalidExportException::tooManyRows($data->format, $cap, $data->rowCount);
        }
    }

    private function throttle(ActorData $actor, ExportReportData $data, ?EditionData $edition): void
    {
        $key = RateLimiters::EXPORT.':'.($actor->id ?? $actor->kind->value);

        if (! $this->limiter->tooManyAttempts($key, self::EXPORTS_PER_MINUTE)) {
            $this->limiter->hit($key, self::RATE_WINDOW_SECONDS);

            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::ReportThrottled,
            actor: $actor,
            editionId: $edition?->id,
            after: ['report' => $data->kind->value, 'format' => $data->format->value],
            reason: RateLimiters::EXPORT,
        ));

        throw ExportRateLimitedException::retryAfter(max(1, $this->limiter->availableIn($key)));
    }

    private function table(ActorData $actor, ExportReportData $data, ?EditionData $edition, CarbonImmutable $generatedAt): ReportTable
    {
        return new ReportTable(
            title: $data->kind->title(),
            subject: $data->subject,
            organisationName: $this->branding->organisationName(),
            logoDataUri: $this->branding->organisationLogoDataUri(),
            accent: $this->accent($actor),
            editionName: $edition->name ?? '',
            isProjected: $data->isProjected,
            isRehearsal: $edition?->isRehearsal() === true,
            generatedAt: $generatedAt->setTimezone($this->timezone)->format('j M Y H:i').' ('.$this->timezone.')',
            generatedBy: $actor->role instanceof Role ? $this->branding->roleLabel($actor->role) : $actor->name,
            filters: $this->filters($data),
            columns: $data->columns,
            rows: $data->rows,
            orientation: $data->kind === ReportKind::ScoreSheet ? ReportOrientation::Portrait : ReportOrientation::forColumnCount(count($data->columns)),
            notes: $data->notes,
            paper: $data->kind->paper(),
            signatures: $data->signatures,
            sections: $data->sections,
        );
    }

    private function accent(ActorData $actor): string
    {
        $panel = $actor->role?->panelId();
        $accent = $panel === null ? '' : $this->branding->panelAccent($panel)['accent'];

        return preg_match(self::HEX_COLOUR, $accent) === 1 ? $accent : self::DEFAULT_ACCENT;
    }

    /**
     * @return list<string>
     */
    private function filters(ExportReportData $data): array
    {
        return $data->dateRange instanceof ReportDateRange ? ['Dates: '.$data->dateRange->label(), ...$data->filters] : $data->filters;
    }

    private function writer(ReportFormat $format): ReportWriter
    {
        return match ($format) {
            ReportFormat::Csv => $this->csv,
            ReportFormat::Xlsx => $this->xlsx,
            ReportFormat::Pdf => $this->pdf,
            ReportFormat::Json => $this->json,
        };
    }

    private function record(ActorData $actor, ExportReportData $data, ?EditionData $edition, int $rows): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::ReportExported,
            actor: $actor,
            editionId: $edition?->id,
            after: [
                'report' => $data->kind->value,
                'format' => $data->format->value,
                'rows' => $rows,
                'projected' => $data->isProjected,
                'filters' => $this->filters($data),
            ],
        ));
    }

    private function download(string $path, ExportReportData $data, ?EditionData $edition, CarbonImmutable $generatedAt): BinaryFileResponse
    {
        $response = new BinaryFileResponse($path, 200, [
            'Content-Type' => $data->format->contentType(),
            'X-Content-Type-Options' => 'nosniff',
        ], false, null, false, false);

        $response->setContentDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            ReportFileName::for($data->kind, $data->format, $edition->name ?? '', $generatedAt->setTimezone($this->timezone)),
        );

        return $response->deleteFileAfterSend();
    }

    private function temporaryPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sems-report-');

        if ($path === false) {
            throw new RuntimeException('A temporary export file could not be created.');
        }

        return $path;
    }

    private function discard(string $path): void
    {
        if (is_file($path)) {
            unlink($path);
        }
    }
}
