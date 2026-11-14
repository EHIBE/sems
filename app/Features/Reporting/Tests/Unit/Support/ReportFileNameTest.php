<?php

declare(strict_types=1);

use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Reporting\Support\ReportFileName;
use Carbon\CarbonImmutable;

it('builds an ascii slug name from the edition, the report and the time', function (): void {
    $at = CarbonImmutable::parse('2026-12-14 20:05:00');

    expect(ReportFileName::for(ReportKind::AuditLog, ReportFormat::Csv, 'Intramurals Ñandú 2026 / "Rehearsal"', $at))
        ->toBe('sems-intramurals-nandu-2026-rehearsal-audit-log-20261214-2005.csv');
});

it('falls back to all when there is no edition name', function (): void {
    expect(ReportFileName::for(ReportKind::Teams, ReportFormat::Pdf, '', CarbonImmutable::parse('2026-12-14 08:00:00')))
        ->toBe('sems-all-teams-20261214-0800.pdf');
});
