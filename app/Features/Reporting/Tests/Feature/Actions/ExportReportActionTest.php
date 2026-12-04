<?php

declare(strict_types=1);

use App\Features\Reporting\Actions\ExportReportAction;
use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\DTOs\ReportDateRange;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Reporting\Exceptions\ExportRateLimitedException;
use App\Features\Reporting\Exceptions\ForbiddenException;
use App\Features\Reporting\Exceptions\InvalidExportException;
use App\Features\Reporting\Policies\ReportingAccess;
use App\Features\Reporting\Tests\Support\AuditRows;
use App\Features\Reporting\Tests\Support\FailingAuditRecorder;
use App\Features\Reporting\Tests\Support\FrozenClock;
use App\Features\Reporting\Tests\Support\ReportFiles;
use App\Features\Reporting\Tests\Support\Users;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\EditionFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\instance;

beforeEach(function (): void {
    FrozenClock::at('2026-12-14 04:05:00');
    EditionFactory::new()->real()->active()->createOne(['name' => 'Intramurals 2026']);
});

/**
 * @param  list<list<int|float|string|null>>  $rows
 */
function reportData(ReportKind $kind = ReportKind::Teams, ReportFormat $format = ReportFormat::Csv, ?array $rows = null, bool $isProjected = false, ?ReportDateRange $range = null, ?int $sourceEditionId = null, ?int $rowCount = null): ExportReportData
{
    $rows ??= [['ABC', 'Ñandú Squad', '12.5', 3]];

    return new ExportReportData(
        kind: $kind,
        format: $format,
        columns: ['Code', 'Name', 'Points', 'Rank'],
        rows: $rows,
        rowCount: $rowCount ?? count($rows),
        filters: ['Category: Sports'],
        isProjected: $isProjected,
        dateRange: $range,
        sourceEditionId: $sourceEditionId,
    );
}

function exportReport(ExportReportData $data, ?ActorData $actor = null): BinaryFileResponse
{
    return resolve(ExportReportAction::class)->execute($actor ?? Users::actor(Role::Organizer), $data);
}

describe('csv', function (): void {
    it('writes a byte order mark, crlf lines and the exact header and rows', function (): void {
        $bytes = ReportFiles::bytes(exportReport(reportData()));

        expect(str_starts_with($bytes, ReportFiles::BYTE_ORDER_MARK))->toBeTrue()
            ->and($bytes)->toContain("\r\n")
            ->and(ReportFiles::csv($bytes))->toBe([
                ['Code', 'Name', 'Points', 'Rank'],
                ['ABC', 'Ñandú Squad', '12.5', '3'],
            ]);
    });

    it('quotes commas, quotes and line breaks and keeps emoji', function (): void {
        $bytes = ReportFiles::bytes(exportReport(reportData(rows: [['A, B', 'Say "hi"', "two\nlines", '🏆 Team']])));

        expect(ReportFiles::csv($bytes)[1])->toBe(['A, B', 'Say "hi"', "two\nlines", '🏆 Team'])
            ->and($bytes)->toContain('"A, B","Say ""hi""","two'."\n".'lines"');
    });

    it('neutralises formula cells and keeps a negative number', function (): void {
        $rows = [['=SUM(A1)', '+1+2', '@cmd', "\tTab"], ["\rReturn", '-cmd', '-12.5', -3]];

        $parsed = ReportFiles::csv(ReportFiles::bytes(exportReport(reportData(rows: $rows))));

        expect($parsed[1])->toBe(["'=SUM(A1)", "'+1+2", "'@cmd", "'\tTab"])
            ->and($parsed[2])->toBe(["'\rReturn", "'-cmd", '-12.5', '-3']);
    });

    it('writes the headers and a no records line for an empty table', function (): void {
        expect(ReportFiles::csv(ReportFiles::bytes(exportReport(reportData(rows: [])))))->toBe([
            ['Code', 'Name', 'Points', 'Rank'],
            ['No records'],
        ]);
    });

    it('adds a status column when the data is projected or from a rehearsal edition', function (): void {
        DB::table('editions')->update(['kind' => 'rehearsal']);

        $parsed = ReportFiles::csv(ReportFiles::bytes(exportReport(reportData(kind: ReportKind::Standings, isProjected: true))));

        expect($parsed[0])->toBe(['Status', 'Code', 'Name', 'Points', 'Rank'])
            ->and($parsed[1][0])->toBe('REHEARSAL, PROJECTED, NOT OFFICIAL');
    });

    it('leaves the status column out of official data', function (): void {
        expect(ReportFiles::csv(ReportFiles::bytes(exportReport(reportData())))[0][0])->toBe('Code');
    });
});

describe('xlsx', function (): void {
    it('writes typed numbers, neutralised text, a bold header and a frozen header row', function (): void {
        $response = exportReport(reportData(format: ReportFormat::Xlsx, rows: [['=1+1', 'Ñandú', '12.5', 3], ['007', '-cmd', '-4', null]]));

        $rows = ReportFiles::xlsx($response);

        expect($rows[0])->toBe(['Code', 'Name', 'Points', 'Rank'])
            ->and($rows[1])->toBe(["'=1+1", 'Ñandú', 12.5, 3])
            ->and($rows[2][0])->toBe('007')
            ->and($rows[2][1])->toBe("'-cmd")
            ->and($rows[2][2])->toBe(-4)
            ->and(ReportFiles::xlsxSheetXml($response))->toContain('ySplit="1"')->toContain('state="frozen"');
    });

    it('writes the headers and a no records line for an empty table', function (): void {
        expect(ReportFiles::xlsx(exportReport(reportData(format: ReportFormat::Xlsx, rows: []))))->toBe([
            ['Code', 'Name', 'Points', 'Rank'],
            ['No records'],
        ]);
    });
});

describe('pdf', function (): void {
    it('renders a pdf with the edition filename and attachment headers', function (): void {
        $response = exportReport(reportData(format: ReportFormat::Pdf));

        expect(str_starts_with(ReportFiles::bytes($response), '%PDF-'))->toBeTrue()
            ->and($response->headers->get('Content-Type'))->toBe('application/pdf')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
            ->and($response->headers->get('Content-Disposition'))->toBe('attachment; filename=sems-intramurals-2026-teams-20261214-1205.pdf');
    });

    it('prints the official header, the rows and page x of y', function (): void {
        $text = ReportFiles::pdfText(ReportFiles::bytes(exportReport(reportData(format: ReportFormat::Pdf), Users::actor(Role::Tabulator))));

        expect($text)->toContain('Teams')
            ->toContain('Intramurals 2026')
            ->toContain('Category: Sports')
            ->toContain('14 Dec 2026 12:05 (Asia/Manila)')
            ->toContain('OFFICIAL RECORD')
            ->toContain('Ñandú Squad')
            ->toContain('Page 1 of 1')
            ->and(str_contains($text, 'PROJECTED'))->toBeFalse();
    });

    it('breaks 500 long rows over numbered pages', function (): void {
        $rows = array_map(static fn (int $index): array => ['T'.$index, str_repeat('Long team name ', 6), (string) $index, $index], range(1, 500));

        $bytes = ReportFiles::bytes(exportReport(reportData(format: ReportFormat::Pdf, rows: $rows)));
        $pages = ReportFiles::pdfPageCount($bytes);

        expect($pages)->toBeGreaterThan(5)
            ->and(ReportFiles::pdfText($bytes))->toContain('Page '.$pages.' of '.$pages)->toContain('T500');
    });

    it('prints a score sheet on US Letter portrait with a signature line for each judge', function (): void {
        $data = new ExportReportData(
            kind: ReportKind::ScoreSheet,
            format: ReportFormat::Pdf,
            columns: ['Entry', 'Stage presence', 'Technique', 'Audience impact', 'Communication', 'Poise', 'Total', 'Place', 'Note'],
            rows: [['BC', '9', '9', '9', '9', '9', '90', '1st', '']],
            rowCount: 1,
            filters: ['Judge: HYS-J01'],
            signatures: [['name' => 'Maria Santos', 'affiliation' => 'Notre Dame of Dadiangas University'], ['name' => 'Jose Cruz', 'affiliation' => null]],
        );

        $bytes = ReportFiles::bytes(exportReport($data, Users::actor(Role::Tabulator)));
        $text = ReportFiles::pdfText($bytes);

        expect($bytes)->toMatch('/MediaBox \[0\.?0* 0\.?0* 612\.?0* 792\.?0*\]/')
            ->and($text)->toContain('Score sheet')
            ->toContain('Maria Santos')
            ->toContain('Notre Dame of Dadiangas University')
            ->toContain('Jose Cruz')
            ->and(AuditRows::all('report.exported')[0]['after']['report'] ?? null)->toBe('score-sheet');
    });

    it('prints the projected and rehearsal bands', function (): void {
        DB::table('editions')->update(['kind' => 'rehearsal']);

        $text = ReportFiles::pdfText(ReportFiles::bytes(exportReport(reportData(kind: ReportKind::Standings, format: ReportFormat::Pdf, isProjected: true))));

        expect($text)->toContain('PROJECTED, NOT OFFICIAL')->toContain('REHEARSAL');
    });

    it('prints markup in a name as text and an empty table as no records', function (): void {
        $text = ReportFiles::pdfText(ReportFiles::bytes(exportReport(reportData(format: ReportFormat::Pdf, rows: [['<b>X</b>', '=1+1', '-4', 1]]))));
        $empty = ReportFiles::pdfText(ReportFiles::bytes(exportReport(reportData(format: ReportFormat::Pdf, rows: []))));

        expect($text)->toContain('<b>X</b>')->toContain('=1+1')
            ->and($empty)->toContain('No records');
    });
});

it('names csv and xlsx files after the edition, the report and the time in manila', function (ReportFormat $format, string $contentType): void {
    $response = exportReport(reportData(format: $format));

    expect($response->headers->get('Content-Disposition'))->toBe('attachment; filename=sems-intramurals-2026-teams-20261214-1205.'.$format->value)
        ->and($response->headers->get('Content-Type'))->toBe($contentType);
})->with([
    'csv' => [ReportFormat::Csv, 'text/csv; charset=UTF-8'],
    'xlsx' => [ReportFormat::Xlsx, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    'json' => [ReportFormat::Json, 'application/json'],
]);

describe('json', function (): void {
    it('writes the same rows keyed by column with a state field', function (): void {
        $decoded = json_decode(ReportFiles::bytes(exportReport(reportData(format: ReportFormat::Json, rows: [['ABC', 'Ñandú Squad', '12.5', 3]]))), true, flags: JSON_THROW_ON_ERROR);

        expect(data_get($decoded, 'report'))->toBe('Teams')
            ->and(data_get($decoded, 'state'))->toBe('Official')
            ->and(data_get($decoded, 'rows'))->toBe([['Code' => 'ABC', 'Name' => 'Ñandú Squad', 'Points' => '12.5', 'Rank' => 3, 'state' => 'Official']]);
    });

    it('marks projected and rehearsal rows and writes an empty list for no rows', function (): void {
        DB::table('editions')->update(['kind' => 'rehearsal']);

        $decoded = json_decode(ReportFiles::bytes(exportReport(reportData(kind: ReportKind::Standings, format: ReportFormat::Json, rows: [], isProjected: true))), true, flags: JSON_THROW_ON_ERROR);

        expect(data_get($decoded, 'rows'))->toBe([])
            ->and(data_get($decoded, 'state'))->toBe('REHEARSAL, PROJECTED, NOT OFFICIAL');
    });
});

it('records who exported which report, the format, the row count and the filters', function (): void {
    $organizer = Users::actor(Role::Organizer);

    exportReport(reportData(format: ReportFormat::Xlsx), $organizer);

    $rows = AuditRows::all('report.exported');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($organizer->id)
        ->and(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of([
            'report' => 'teams',
            'format' => 'xlsx',
            'rows' => 1,
            'projected' => false,
            'filters' => ['Category: Sports'],
        ]));
});

it('allows each report only to the roles of the export matrix', function (ReportKind $kind, Role $role): void {
    $actor = Users::actor($role);
    $isAllowed = in_array($role, ReportingAccess::rolesFor($kind), true);
    $range = $kind->needsDateRange() ? ReportDateRange::fromInput('2026-12-01', '2026-12-14', 'Asia/Manila') : null;

    $attempt = fn (): BinaryFileResponse => exportReport(reportData(kind: $kind, range: $range), $actor);

    if ($isAllowed) {
        expect($attempt())->toBeInstanceOf(BinaryFileResponse::class);

        return;
    }

    expect($attempt)->toThrow(ForbiddenException::class)
        ->and(AuditRows::all('auth.denied')[0]['reason'] ?? null)->toBe('reports.export.'.$kind->value)
        ->and(AuditRows::count('report.exported'))->toBe(0);
})->with(ReportKind::cases())->with([Role::SuperAdmin, Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('refuses and audits rows read from another edition', function (): void {
    $otherEdition = EditionFactory::new()->real()->closed()->createOne()->id;

    expect(fn (): BinaryFileResponse => exportReport(reportData(sourceEditionId: $otherEdition)))->toThrow(ForbiddenException::class, 'another edition')
        ->and(AuditRows::all('auth.denied')[0]['reason'] ?? null)->toBe('reports.export.teams.other_edition')
        ->and(AuditRows::count('report.exported'))->toBe(0);
});

it('refuses a pdf over its lower cap and points to csv or excel', function (): void {
    expect(fn (): BinaryFileResponse => exportReport(reportData(format: ReportFormat::Pdf, rowCount: ReportKind::Teams->rowCap(ReportFormat::Pdf) + 1)))
        ->toThrow(InvalidExportException::class, 'The limit is 1000. Narrow the filters or choose CSV or Excel.');
});

it('refuses more rows than the cap of the report', function (): void {
    expect(fn (): BinaryFileResponse => exportReport(reportData(rowCount: ReportKind::Teams->rowCap(ReportFormat::Csv) + 1)))
        ->toThrow(InvalidExportException::class, 'The limit is 5000');
});

it('refuses the eleventh export in a minute, says when to retry and audits it', function (): void {
    $organizer = Users::actor(Role::Organizer);

    foreach (range(1, ExportReportAction::EXPORTS_PER_MINUTE) as $ignored) {
        exportReport(reportData(), $organizer);
    }

    $refusal = null;

    try {
        exportReport(reportData(), $organizer);
    } catch (ExportRateLimitedException $exportRateLimitedException) {
        $refusal = $exportRateLimitedException;
    }

    expect($refusal?->problemExtensions()['retry_after'] ?? 0)->toBeGreaterThan(0)
        ->and(AuditRows::count('report.throttled'))->toBe(1)
        ->and(AuditRows::count('report.exported'))->toBe(ExportReportAction::EXPORTS_PER_MINUTE);
});

it('gives no file when the audit row cannot be written', function (): void {
    instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::ReportExported));
    $before = File::glob(sys_get_temp_dir().'/sems-report-*');

    expect(fn (): BinaryFileResponse => exportReport(reportData()))->toThrow(RuntimeException::class, 'The audit log is unavailable.')
        ->and(File::glob(sys_get_temp_dir().'/sems-report-*'))->toBe($before);
});
