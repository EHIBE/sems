<?php

declare(strict_types=1);

use App\Features\Directory\Models\Category;
use App\Features\Standings\Actions\ApproveDeductionReportAction;
use App\Features\Standings\Actions\FileDeductionReportAction;
use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Actions\ReopenDeductionReportAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\Actions\WithdrawDeductionReportAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Events\DeductionReported;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Exceptions\InvalidDeductionReportException;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\Deliberation;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Features\Submissions\Tests\Support\PhotoFiles;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\DeductionFactory;
use Database\Factories\DeductionReportFactory;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\assertDatabaseCount;

beforeEach(function (): void {
    Storage::fake('local');
    FrozenClock::at('2026-12-14 04:00:00');
});

function categoryWorld(): StandingsWorld
{
    $world = StandingsWorld::forDeliberation();

    foreach ([StandingsWorld::SPORTS, StandingsWorld::ACADEMICS] as $categoryId) {
        if (! Category::query()->whereKey($categoryId)->exists()) {
            CategoryFactory::new()->createOne(['id' => $categoryId]);
        }
    }

    return $world;
}

function categoryReportInput(StandingsWorld $world, int $teamId = Scene::BC, int $tenths = 50, ?int $categoryId = StandingsWorld::SPORTS, ?int $eventId = null, DeductionKind $kind = DeductionKind::Fixed, ?int $roundId = null): DeductionReportData
{
    return new DeductionReportData(
        editionId: $world->editionId,
        eventId: $eventId,
        teamId: $teamId,
        roundId: $roundId,
        pointsTenths: $tenths,
        guidelineArticle: 'Socio-Cultural Art. II',
        note: 'The delegation arrived after the call time for every Sports event that day.',
        occurredAt: CarbonImmutable::parse('2026-12-13 13:40:00', 'UTC'),
        photos: [PhotoFiles::jpeg()],
        kind: $kind,
        percentHundredths: $kind->isPercent() ? 500 : null,
        categoryId: $categoryId,
    );
}

function fileCategoryReport(DeductionReportData $data): DeductionReport
{
    return resolve(FileDeductionReportAction::class)->execute(Users::actor(Role::Organizer), $data);
}

function categoryReport(StandingsWorld $world, int $teamId = Scene::BC, int $tenths = 50, int $categoryId = StandingsWorld::SPORTS): DeductionReport
{
    return DeductionReportFactory::new()->forCategory($world->editionId, $categoryId, $teamId)->tenths($tenths)->createOne(['occurred_at' => CarbonImmutable::parse('2026-12-13 17:00:00', 'UTC')]);
}

function categoryRow(StandingsWorld $world, StandingView $view, string $teamCode): StandingRowData
{
    $standings = resolve(StandingsQuery::class)->latest($world->editionId, $view);
    $rows = $standings instanceof StandingsData ? $standings->rows : [];

    return array_values(array_filter($rows, static fn (StandingRowData $row): bool => $row->teamCode === $teamCode))[0];
}

function startCategoryDeliberation(ActorData $tabulator, StandingsWorld $world): Deliberation
{
    $deliberation = resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);

    return $deliberation;
}

it('files a category total report, audits the category and announces it', function (): void {
    Event::fake([DeductionReported::class]);
    $world = categoryWorld();

    $report = resolve(FileDeductionReportAction::class)->execute(Users::actor(Role::Organizer), categoryReportInput($world));

    expect($report->event_id)->toBeNull()
        ->and($report->category_id)->toBe(StandingsWorld::SPORTS)
        ->and($report->status)->toBe(DeductionReportStatus::Pending)
        ->and(AuditLogReader::all('deduction_report.filed')[0]['after'])->toMatchArray(['event_id' => null, 'category_id' => StandingsWorld::SPORTS, 'points_tenths' => 50]);

    Event::assertDispatched(DeductionReported::class, fn (DeductionReported $event): bool => $event->eventId === null && $event->categoryId === StandingsWorld::SPORTS);
});

it('refuses a category report with two targets, a round, another kind, an unscored category or a team without an entry', function (Closure $input, string $message): void {
    $world = categoryWorld();

    expect(fn (): mixed => $input($world))->toThrow(InvalidDeductionReportException::class, $message);

    assertDatabaseCount('deduction_reports', 0);
})->with([
    'both targets' => [fn (StandingsWorld $world): DeductionReport => fileCategoryReport(categoryReportInput($world, eventId: StandingsWorld::BASKETBALL)), 'one event or from one category total'],
    'a round' => [fn (StandingsWorld $world): DeductionReport => fileCategoryReport(categoryReportInput($world, roundId: 1)), 'one event or from one category total'],
    'per judge' => [fn (StandingsWorld $world): DeductionReport => fileCategoryReport(categoryReportInput($world, kind: DeductionKind::PerJudge)), 'must be fixed points'],
    'percent' => [fn (StandingsWorld $world): DeductionReport => fileCategoryReport(categoryReportInput($world, kind: DeductionKind::Percent)), 'must be fixed points'],
    'no scored event' => [fn (StandingsWorld $world): DeductionReport => fileCategoryReport(categoryReportInput($world, categoryId: 999)), 'with a scored event in the current edition'],
    'team not entered' => [fn (StandingsWorld $world): DeductionReport => fileCategoryReport(categoryReportInput($world, teamId: 999)), 'no entry in any scored event of that category'],
]);

it('refuses a category of another edition', function (): void {
    $world = categoryWorld();
    $world->scoredEvent(901, 'Elsewhere', categoryId: 77, categoryName: 'Elsewhere', editionId: $world->editionId + 1);

    expect(fn (): DeductionReport => resolve(FileDeductionReportAction::class)->execute(Users::actor(Role::Organizer), categoryReportInput($world, categoryId: 77)))
        ->toThrow(InvalidDeductionReportException::class, 'with a scored event in the current edition');
});

it('takes an approved category report off the projected category points and total, never off a line or a medal', function (): void {
    $world = categoryWorld();
    $tabulator = Users::actor(Role::Tabulator);
    startCategoryDeliberation($tabulator, $world);
    $official = categoryRow($world, StandingView::Official, 'BC');
    $report = categoryReport($world);

    resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id);
    $projected = categoryRow($world, StandingView::Projected, 'BC');

    expect(Deduction::query()->sole()->only(['event_id', 'category_id', 'deduction_report_id']))->toBe(['event_id' => null, 'category_id' => StandingsWorld::SPORTS, 'deduction_report_id' => $report->id])
        ->and($projected->totalPointsTenths)->toBe($official->totalPointsTenths - 50)
        ->and($projected->lines)->toEqual($official->lines)
        ->and($projected->gold)->toBe($official->gold)
        ->and($projected->categoryDeductionsByDay)->toBe(['2026-12-14' => 50])
        ->and(categoryRow($world, StandingView::Official, 'BC')->totalPointsTenths)->toBe($official->totalPointsTenths)
        ->and(AuditLogReader::all('deduction.recorded')[0]['after'])->toMatchArray(['event_id' => null, 'category_id' => StandingsWorld::SPORTS])
        ->and(AuditLogReader::all('deduction_report.approved')[0]['after'])->toMatchArray(['event_id' => null, 'category_id' => StandingsWorld::SPORTS]);
});

it('refuses to approve above the raw category points of the team and names the category', function (): void {
    $world = categoryWorld();
    $tabulator = Users::actor(Role::Tabulator);
    startCategoryDeliberation($tabulator, $world);
    $raw = array_sum(array_map(static fn (EventPointsLineData $line): int => $line->categoryId === StandingsWorld::SPORTS ? $line->pointsTenths : 0, categoryRow($world, StandingView::Official, 'CEAT')->lines));
    $report = categoryReport($world, Scene::CEAT, $raw + 1);

    expect(fn (): DeductionReport => resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id))
        ->toThrow(InvalidDeductionException::class, 'Sports deductions for CEAT would exceed its');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending);
    assertDatabaseCount('deductions', 0);
});

it('records an approved category report when the deliberation starts', function (): void {
    $world = categoryWorld();
    $tabulator = Users::actor(Role::Tabulator);
    $report = categoryReport($world);
    resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id);

    startCategoryDeliberation($tabulator, $world);

    expect(Deduction::query()->sole()->category_id)->toBe(StandingsWorld::SPORTS)
        ->and($report->refresh()->status)->toBe(DeductionReportStatus::Approved);
});

it('returns an approved category report to pending by removing its deduction', function (): void {
    $world = categoryWorld();
    $tabulator = Users::actor(Role::Tabulator);
    startCategoryDeliberation($tabulator, $world);
    $before = categoryRow($world, StandingView::Projected, 'BC')->totalPointsTenths;
    $report = categoryReport($world);
    resolve(ApproveDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id);

    resolve(ReopenDeductionReportAction::class)->execute($tabulator, $world->editionId, $report->id, 'Approved by mistake, check again.');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending)
        ->and(Deduction::query()->sole()->isActive())->toBeFalse()
        ->and(categoryRow($world, StandingView::Projected, 'BC')->totalPointsTenths)->toBe($before)
        ->and(AuditLogReader::all('deduction.removed')[0]['before'])->toMatchArray(['event_id' => null, 'category_id' => StandingsWorld::SPORTS]);
});

it('lets SSG withdraw its own category report', function (): void {
    $world = categoryWorld();
    $organizer = Users::actor(Role::Organizer);
    $report = resolve(FileDeductionReportAction::class)->execute($organizer, categoryReportInput($world));

    expect(resolve(WithdrawDeductionReportAction::class)->execute($organizer, $world->editionId, $report->id)->status)->toBe(DeductionReportStatus::Withdrawn);
});

it('names a pending category report and refuses to finalize a category total over its raw points', function (): void {
    $world = categoryWorld();
    $tabulator = Users::actor(Role::Tabulator);
    $deliberation = startCategoryDeliberation($tabulator, $world);
    $pending = categoryReport($world, Scene::CEAT);

    expect(fn (): Deliberation => resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'COA read every deduction aloud and agreed.'))
        ->toThrow(DeliberationStateException::class, 'Still pending: CEAT in Sports total.');

    $pending->update(['status' => DeductionReportStatus::Rejected]);
    DeductionFactory::new()->in($deliberation, null, Scene::CEAT, StandingsWorld::SPORTS)->createOne(['points_tenths' => 99999]);

    expect(fn (): Deliberation => resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'COA read every deduction aloud and agreed.'))
        ->toThrow(DeliberationStateException::class, 'CEAT in Sports total');
});
