<?php

declare(strict_types=1);

use App\Features\Standings\Actions\ApproveDeductionReportAction;
use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\RejectDeductionReportAction;
use App\Features\Standings\Actions\RemoveDeductionAction;
use App\Features\Standings\Actions\ReopenDeductionReportAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\DeductionReportStateException;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Exceptions\InvalidDeductionReportException;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\Deliberation;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FailingAuditRecorder;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\DeductionReportFactory;

use function Pest\Laravel\assertDatabaseCount;

const REVIEW_REASON = 'The photo shows another team in that court.';

const REVIEW_FINALIZE_NOTE = 'COA read every deduction aloud and agreed.';

beforeEach(function (): void {
    FrozenClock::at('2026-12-14 04:00:00');
});

function pendingReport(StandingsWorld $world, int $eventId = StandingsWorld::BASKETBALL, int $teamId = Scene::BC, int $tenths = 30): DeductionReport
{
    return DeductionReportFactory::new()->forTeam($world->editionId, $eventId, $teamId)->tenths($tenths)->createOne();
}

/**
 * @return array<string, int>
 */
function reviewTotals(StandingsWorld $world, StandingView $view): array
{
    $standings = resolve(StandingsQuery::class)->latest($world->editionId, $view);
    $totals = [];

    foreach ($standings instanceof StandingsData ? $standings->rows : [] as $row) {
        $totals[$row->teamCode] = $row->totalPointsTenths;
    }

    return $totals;
}

function startDeliberation(ActorData $tabulator, StandingsWorld $world): Deliberation
{
    return resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
}

it('approves a report before the deliberation without deducting, then counts it once the deliberation starts', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    $report = pendingReport($world);

    $approved = resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id);

    expect($approved->status)->toBe(DeductionReportStatus::Approved)
        ->and($approved->reviewed_by)->toBe($tabulator->id)
        ->and($approved->reviewed_at?->toDateTimeString())->toBe('2026-12-14 04:00:00')
        ->and(Deduction::query()->count())->toBe(0)
        ->and(AuditLogReader::all('deduction_report.approved')[0]['after'])->toHaveKey('deduction_id', null);

    startDeliberation($tabulator, $world);
    $deduction = Deduction::query()->sole();

    expect($deduction->deduction_report_id)->toBe($report->id)
        ->and($deduction->points_tenths)->toBe(30)
        ->and($deduction->reason)->toBe($report->reason())
        ->and(reviewTotals($world, StandingView::Projected)['BC'])->toBe(240)
        ->and(reviewTotals($world, StandingView::Official)['BC'])->toBe(270);
});

it('approves a report in the deliberation and deducts it at once in the projected standings only', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    startDeliberation($tabulator, $world);
    $report = pendingReport($world);

    resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id);

    expect(Deduction::query()->sole()->deduction_report_id)->toBe($report->id)
        ->and(reviewTotals($world, StandingView::Projected)['BC'])->toBe(240)
        ->and(reviewTotals($world, StandingView::Official)['BC'])->toBe(270)
        ->and(AuditLogReader::all('deduction.recorded')[0]['after']['deduction_report_id'] ?? null)->toBe($report->id);
});

it('refuses to approve above the team points in the event and keeps the report pending', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    startDeliberation($tabulator, $world);
    $report = pendingReport($world, StandingsWorld::CHESS, Scene::CHS, 10);

    expect(fn (): DeductionReport => resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id))
        ->toThrow(InvalidDeductionException::class, 'At most 0.0');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending);
    assertDatabaseCount('deductions', 0);
});

it('refuses a second approval and a rejection after an approval', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    startDeliberation($tabulator, $world);
    $report = pendingReport($world);
    $approve = resolve(ApproveDeductionReportAction::class);

    $approve->execute($tabulator, $world->editionId, $report->id);

    expect(fn (): DeductionReport => $approve->execute($tabulator, $world->editionId, $report->id))->toThrow(DeductionReportStateException::class, 'already approved')
        ->and(fn (): DeductionReport => resolve(RejectDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id, REVIEW_REASON))->toThrow(DeductionReportStateException::class, 'already approved');

    assertDatabaseCount('deductions', 1);
});

it('rolls the approval and its deduction back when the audit fails', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    startDeliberation($tabulator, $world);
    $report = pendingReport($world);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn (): DeductionReport => resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id))->toThrow(RuntimeException::class);

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending);
    assertDatabaseCount('deductions', 0);
});

it('rejects a pending report with a reason SSG can read', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    $report = pendingReport($world);

    $rejected = resolve(RejectDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id, '  '.REVIEW_REASON.'  ');

    expect($rejected->status)->toBe(DeductionReportStatus::Rejected)
        ->and($rejected->review_reason)->toBe(REVIEW_REASON)
        ->and($rejected->reviewed_by)->toBe($tabulator->id)
        ->and(AuditLogReader::all('deduction_report.rejected')[0]['reason'])->toBe(REVIEW_REASON)
        ->and(fn (): DeductionReport => resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id))->toThrow(DeductionReportStateException::class, 'already rejected');
});

it('refuses a rejection reason outside 10 to 500 characters', function (string $reason, string $message): void {
    $world = StandingsWorld::forDeliberation();
    $report = pendingReport($world);

    expect(fn (): DeductionReport => resolve(RejectDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $report->id, $reason))
        ->toThrow(InvalidDeductionException::class, $message);

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending);
})->with([
    'too short' => ['   short   ', 'at least 10'],
    'too long' => [str_repeat('a', 501), 'at most 500'],
]);

it('returns an approved report to pending before the deliberation', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    $report = pendingReport($world);
    resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id);

    $reopened = resolve(ReopenDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id, 'Approved by mistake, check again.');

    expect($reopened->status)->toBe(DeductionReportStatus::Pending)
        ->and($reopened->reviewed_by)->toBeNull()
        ->and($reopened->review_reason)->toBe('Approved by mistake, check again.')
        ->and(AuditLogReader::all('deduction_report.reopened'))->toHaveCount(1);
});

it('returns an approved report to pending in the deliberation by removing its deduction', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    startDeliberation($tabulator, $world);
    $report = pendingReport($world);
    resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id);

    resolve(ReopenDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id, 'Approved by mistake, check again.');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending)
        ->and(Deduction::query()->sole()->isActive())->toBeFalse()
        ->and(reviewTotals($world, StandingView::Projected)['BC'])->toBe(270)
        ->and(AuditLogReader::all('deduction_report.reopened'))->toHaveCount(1)
        ->and(AuditLogReader::all('deduction.removed'))->toHaveCount(1);
});

it('returns the report to pending when COA removes its deduction directly', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    startDeliberation($tabulator, $world);
    $report = pendingReport($world);
    resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id);

    resolve(RemoveDeductionAction::class)->execute($tabulator, $world->editionId, Deduction::query()->sole()->id, 'The photo was of a different night.');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending)
        ->and($report->review_reason)->toBe('The photo was of a different night.');
});

it('refuses to return a pending or rejected report to pending', function (): void {
    $world = StandingsWorld::forDeliberation();
    $report = pendingReport($world);

    expect(fn (): DeductionReport => resolve(ReopenDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $report->id, REVIEW_REASON))
        ->toThrow(DeductionReportStateException::class, 'Only an approved report');
});

it('sends an approved report over the cap back to pending when the deliberation starts', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    $fits = pendingReport($world, StandingsWorld::BASKETBALL, Scene::CEAT, 80);
    $over = pendingReport($world, StandingsWorld::BASKETBALL, Scene::CEAT, 10);
    $approve = resolve(ApproveDeductionReportAction::class);
    $approve->execute($tabulator, $world->editionId, $fits->id);
    $approve->execute($tabulator, $world->editionId, $over->id);

    startDeliberation($tabulator, $world);

    expect($fits->refresh()->status)->toBe(DeductionReportStatus::Approved)
        ->and($over->refresh()->status)->toBe(DeductionReportStatus::Pending)
        ->and($over->review_reason)->toStartWith(StartDeliberationAction::NOT_COUNTED)
        ->and(Deduction::query()->sole()->deduction_report_id)->toBe($fits->id);
});

it('refuses to finalize while a report is pending and names it', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    startDeliberation($tabulator, $world);
    $report = pendingReport($world, StandingsWorld::CHESS, Scene::CEAT);

    expect(fn (): Deliberation => resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, REVIEW_FINALIZE_NOTE))
        ->toThrow(DeliberationStateException::class, 'Still pending: CEAT in Chess.');

    resolve(RejectDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id, REVIEW_REASON);

    expect(resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, REVIEW_FINALIZE_NOTE)->status->value)->toBe('finalized')
        ->and(fn (): DeductionReport => resolve(ReopenDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id, REVIEW_REASON))->toThrow(DeductionReportStateException::class, 'before the final deliberation is finalized');
});

it('refuses every reviewer but COA and writes an auth.denied row', function (Role $role, string $action): void {
    $world = StandingsWorld::forDeliberation();
    $report = pendingReport($world);
    $actor = Users::actor($role);

    $call = match ($action) {
        'approve' => fn (): DeductionReport => resolve(ApproveDeductionReportAction::class)->execute($actor, $world->editionId, $report->id),
        'reject' => fn (): DeductionReport => resolve(RejectDeductionReportAction::class)->execute($actor, $world->editionId, $report->id, REVIEW_REASON),
        default => fn (): DeductionReport => resolve(ReopenDeductionReportAction::class)->execute($actor, $world->editionId, $report->id, REVIEW_REASON),
    };

    expect($call)->toThrow(ForbiddenException::class);

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending)
        ->and(AuditLogReader::all('auth.denied')[0]['reason'])->toBe('standings.deliberate');
})->with([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer])->with(['approve', 'reject', 'reopen']);

it('answers a report of another edition as not found', function (): void {
    $world = StandingsWorld::forDeliberation();
    $foreign = DeductionReportFactory::new()->createOne();

    expect(fn (): DeductionReport => resolve(ApproveDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $foreign->id))
        ->toThrow(InvalidDeductionReportException::class, 'was not found');
});
