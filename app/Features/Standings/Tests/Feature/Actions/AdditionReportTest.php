<?php

declare(strict_types=1);

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Standings\Actions\ApproveDeductionReportAction;
use App\Features\Standings\Actions\FileDeductionReportAction;
use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Actions\RejectDeductionReportAction;
use App\Features\Standings\Actions\ReopenDeductionReportAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\Actions\UpdateDeductionReportAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\ReportDirection;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\DeductionReportStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidDeductionReportException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Audit\AuditAction;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\DeductionReportFactory;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    FrozenClock::at('2026-12-14 04:00:00');
});

function additionReportInput(StandingsWorld $world, int $teamId = Scene::SHS, ?int $eventId = null, int $tenths = 500, ?int $roundId = null, ?int $categoryId = null, DeductionKind $kind = DeductionKind::Fixed): DeductionReportData
{
    return new DeductionReportData(
        editionId: $world->editionId,
        eventId: $eventId,
        teamId: $teamId,
        roundId: $roundId,
        pointsTenths: $tenths,
        guidelineArticle: 'War on Waste',
        note: 'The delegation earned 16 to 20 hearts for its cleanliness today.',
        occurredAt: CarbonImmutable::parse('2026-12-13 13:40:00', 'UTC'),
        kind: $kind,
        categoryId: $categoryId,
        direction: ReportDirection::Addition,
    );
}

function fileAdditionReport(StandingsWorld $world, ?DeductionReportData $data = null): DeductionReport
{
    return resolve(FileDeductionReportAction::class)->execute(Users::actor(Role::Organizer), $data ?? additionReportInput($world));
}

function approveReport(ActorData $actor, StandingsWorld $world, DeductionReport $report): DeductionReport
{
    return resolve(ApproveDeductionReportAction::class)->execute($actor, $world->editionId, $report->id);
}

function officialTotal(StandingsWorld $world, StandingView $view, string $code): int
{
    $standings = resolve(StandingsQuery::class)->latest($world->editionId, $view);

    foreach ($standings instanceof StandingsData ? $standings->rows : [] as $row) {
        if ($row->teamCode === $code) {
            return $row->totalPointsTenths;
        }
    }

    return -1;
}

it('files an addition report with no photo, pending, and audits its direction', function (): void {
    $world = StandingsWorld::forDeliberation();

    $report = fileAdditionReport($world);

    expect($report->direction)->toBe(ReportDirection::Addition)
        ->and($report->status)->toBe(DeductionReportStatus::Pending)
        ->and($report->event_id)->toBeNull()
        ->and($report->photos)->toHaveCount(0)
        ->and(AuditLogReader::all('deduction_report.filed')[0]['after']['direction'] ?? null)->toBe('addition')
        ->and(Addition::query()->count())->toBe(0);
});

it('approves an addition report into one addition that counts only after the deliberation is finalized', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official, StandingView::Projected);
    $before = officialTotal($world, StandingView::Official, 'SHS');
    $report = fileAdditionReport($world, additionReportInput($world, Scene::SHS, StandingsWorld::CHESS));

    $approved = approveReport($tabulator, $world, $report);
    $addition = Addition::query()->sole();

    expect($approved->status)->toBe(DeductionReportStatus::Approved)
        ->and($addition->deduction_report_id)->toBe($report->id)
        ->and($addition->points_tenths)->toBe(500)
        ->and($addition->title)->toBe('War on Waste')
        ->and($addition->event_id)->toBe(StandingsWorld::CHESS)
        ->and($addition->recorded_by)->toBe($tabulator->id)
        ->and(AuditLogReader::all('deduction_report.approved')[0]['after']['addition_id'] ?? null)->toBe($addition->id)
        ->and(officialTotal($world, StandingView::Official, 'SHS'))->toBe($before)
        ->and(officialTotal($world, StandingView::Projected, 'SHS'))->toBe($before);

    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);

    expect(Deduction::query()->count())->toBe(0)
        ->and(officialTotal($world, StandingView::Projected, 'SHS'))->toBe($before + 500)
        ->and(officialTotal($world, StandingView::Official, 'SHS'))->toBe($before);

    resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'COA read every addition aloud and agreed.');

    expect(officialTotal($world, StandingView::Official, 'SHS'))->toBe($before + 500);
});

it('approves an addition report twice into one addition only', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    $report = fileAdditionReport($world);

    approveReport($tabulator, $world, $report);

    expect(fn (): DeductionReport => approveReport($tabulator, $world, $report))->toThrow(DeductionReportStateException::class)
        ->and(Addition::query()->count())->toBe(1);
});

it('refuses an organizer who approves or rejects a report', function (): void {
    $world = StandingsWorld::forDeliberation();
    $organizer = Users::actor(Role::Organizer);
    $report = fileAdditionReport($world);

    expect(fn (): DeductionReport => approveReport($organizer, $world, $report))->toThrow(ForbiddenException::class)
        ->and(fn (): DeductionReport => resolve(RejectDeductionReportAction::class)->execute($organizer, $world->editionId, $report->id, 'Not enough hearts to count.'))->toThrow(ForbiddenException::class)
        ->and($report->refresh()->status)->toBe(DeductionReportStatus::Pending)
        ->and(Addition::query()->count())->toBe(0);
});

it('refuses a reviewer who approves or rejects a report they filed', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    $report = DeductionReportFactory::new()->addition()->forTeam($world->editionId, StandingsWorld::CHESS, Scene::SHS)->createOne(['filed_by' => $tabulator->id, 'event_id' => null]);

    expect(fn (): DeductionReport => approveReport($tabulator, $world, $report))->toThrow(ForbiddenException::class, 'you filed yourself')
        ->and(fn (): DeductionReport => resolve(RejectDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id, 'Not enough hearts to count.'))->toThrow(ForbiddenException::class)
        ->and(Addition::query()->count())->toBe(0)
        ->and(AuditLogEntry::query()->where('action', AuditAction::AuthDenied->value)->where('actor_id', $tabulator->id)->count())->toBe(2);
});

it('refuses COA who edits a filed report', function (): void {
    $world = StandingsWorld::forDeliberation();
    $report = fileAdditionReport($world);

    expect(fn (): DeductionReport => resolve(UpdateDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $report->id, additionReportInput($world, tenths: 9000)))->toThrow(ForbiddenException::class)
        ->and($report->refresh()->points_tenths)->toBe(500);
});

it('refuses to change the direction of a filed report', function (): void {
    $world = StandingsWorld::forDeliberation();
    $organizer = Users::actor(Role::Organizer);
    $report = resolve(FileDeductionReportAction::class)->execute($organizer, additionReportInput($world));
    $data = new DeductionReportData($world->editionId, StandingsWorld::BASKETBALL, Scene::SHS, null, 500, 'Art. IV, Sec. 2', 'The team practised past the curfew in the covered court.', CarbonImmutable::parse('2026-12-13 13:40:00', 'UTC'));

    expect(fn (): DeductionReport => resolve(UpdateDeductionReportAction::class)->execute($organizer, $report->id, $data))->toThrow(InvalidDeductionReportException::class, 'cannot change');
});

it('returns an approved addition report to pending and takes its addition away', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    $report = fileAdditionReport($world);
    approveReport($tabulator, $world, $report);

    $reopened = resolve(ReopenDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id, 'SSG sent the wrong team for it.');

    expect($reopened->status)->toBe(DeductionReportStatus::Pending)
        ->and(Addition::query()->sole()->isActive())->toBeFalse();

    approveReport($tabulator, $world, $report);

    expect(Addition::query()->whereNull('removed_at')->count())->toBe(1);
});

it('rejects an addition report without adding anything', function (): void {
    $world = StandingsWorld::forDeliberation();
    $report = fileAdditionReport($world);

    $rejected = resolve(RejectDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $report->id, 'The hearts were not counted that day.');

    expect($rejected->status)->toBe(DeductionReportStatus::Rejected)
        ->and(Addition::query()->count())->toBe(0);
});

it('refuses an addition report that targets a round, a category or a percent, a team not entered, or no points', function (): void {
    $world = StandingsWorld::forDeliberation();
    $inputs = [
        additionReportInput($world, eventId: StandingsWorld::BASKETBALL, roundId: 1),
        additionReportInput($world, categoryId: 1),
        additionReportInput($world, kind: DeductionKind::Percent),
        additionReportInput($world, teamId: 999),
        additionReportInput($world, tenths: 0),
    ];

    foreach ($inputs as $input) {
        expect(fn (): DeductionReport => fileAdditionReport($world, $input))->toThrow(InvalidDeductionReportException::class);
    }

    expect(DeductionReport::query()->count())->toBe(0);
});
