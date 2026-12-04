<?php

declare(strict_types=1);

namespace App\Features\Reporting\Enums;

enum ReportKind: string
{
    case Standings = 'standings';
    case DayPoints = 'day-points';
    case ConsolidationBoard = 'consolidation-board';
    case Additions = 'additions';
    case JudgingProgress = 'judging-progress';
    case ResultSheet = 'result-sheet';
    case Events = 'events';
    case Schedule = 'schedule';
    case Rounds = 'rounds';
    case Teams = 'teams';
    case Categories = 'categories';
    case Venues = 'venues';
    case ResultFeed = 'result-feed';
    case AuditLog = 'audit-log';
    case ScoreSheet = 'score-sheet';

    private const int ROW_CAP = 5000;

    private const int AUDIT_ROW_CAP = 10000;

    private const int PDF_ROW_CAP = 1000;

    public function title(): string
    {
        return match ($this) {
            self::Standings => 'Standings',
            self::DayPoints => 'Day points',
            self::ConsolidationBoard => 'Consolidation board',
            self::Additions => 'Additions',
            self::JudgingProgress => 'Judging progress',
            self::ResultSheet => 'Result sheet',
            self::Events => 'Events',
            self::Schedule => 'Schedule',
            self::Rounds => 'Rounds',
            self::Teams => 'Teams',
            self::Categories => 'Categories',
            self::Venues => 'Venues',
            self::ResultFeed => 'Result feed',
            self::AuditLog => 'Audit log',
            self::ScoreSheet => 'Score sheet',
        };
    }

    public function rowCap(ReportFormat $format): int
    {
        if ($format === ReportFormat::Pdf) {
            return self::PDF_ROW_CAP;
        }

        return $this === self::AuditLog ? self::AUDIT_ROW_CAP : self::ROW_CAP;
    }

    public function paper(): string
    {
        return $this === self::ScoreSheet ? 'letter' : 'a4';
    }

    public function needsDateRange(): bool
    {
        return $this === self::AuditLog;
    }
}
