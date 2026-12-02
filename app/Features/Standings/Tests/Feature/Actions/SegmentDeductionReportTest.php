<?php

declare(strict_types=1);

use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Standings\Actions\ApproveDeductionReportAction;
use App\Features\Standings\Actions\FileDeductionReportAction;
use App\Features\Standings\Actions\ReopenDeductionReportAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\Contracts\SegmentDeductions;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\DTOs\SegmentDeductionData;
use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Events\SegmentDeductionsChanged;
use App\Features\Standings\Exceptions\DeductionReportStateException;
use App\Features\Standings\Exceptions\InvalidDeductionReportException;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Tests\Support\PhotoFiles;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Database\Factories\ResultVersionFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

const SEGMENT_PAGEANT = 300;
const SEGMENT_TALENT = 301;
const SEGMENT_ON_THE_GO = 302;

beforeEach(function (): void {
    Storage::fake('local');
    FrozenClock::at('2026-12-14 04:00:00');
});

function segmentWorld(?int $crownVersionId = null): StandingsWorld
{
    $world = StandingsWorld::forDeliberation();

    addSegmentEvent($world, new SegmentEventRow(SEGMENT_PAGEANT, 'Hiyas: Binibini', false, null, $crownVersionId));
    addSegmentEvent($world, new SegmentEventRow(SEGMENT_TALENT, 'Hiyas: Binibini, Talent', true, SEGMENT_PAGEANT, null));
    addSegmentEvent($world, new SegmentEventRow(SEGMENT_ON_THE_GO, 'Hiyas: Binibini, Hiyas on the Go', false, SEGMENT_PAGEANT, null));

    return $world;
}

final readonly class SegmentEventRow
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $isJudged,
        public ?int $parentId,
        public ?int $officialVersionId,
    ) {}
}

function addSegmentEvent(StandingsWorld $world, SegmentEventRow $row): void
{
    if (! DB::table('events')->where('id', $row->id)->exists()) {
        EventFactory::new()->forEdition($world->editionId)->createOne(['id' => $row->id, 'name' => $row->name]);
    }

    $world->events->add(new EventData(
        id: $row->id,
        editionId: $world->editionId,
        categoryId: StandingsWorld::SPORTS,
        categoryName: 'Socio-Cultural',
        name: $row->name,
        scoringFormat: ScoringFormat::Rubric,
        isScored: true,
        isJudged: $row->isJudged,
        tiePolicy: TiePolicy::Average,
        forfeitPolicy: ForfeitPolicy::CloseGap,
        roundRule: RoundRule::None,
        releaseDelayOverride: null,
        officialVersionId: $row->officialVersionId,
        lockedAt: null,
        isPageant: $row->parentId === null,
        parentEventId: $row->parentId,
        segmentWeightHundredths: $row->parentId === null ? null : 5000,
    ), array_map(static fn (int $teamId): EntryData => new EntryData(
        id: $row->id * 10 + $teamId,
        eventId: $row->id,
        teamId: $teamId,
        teamCode: Scene::teams()[$teamId]->code,
        teamName: Scene::teams()[$teamId]->name,
        squadName: Scene::teams()[$teamId]->squadName,
        label: null,
        colorFill: Scene::teams()[$teamId]->colorFill,
        colorText: Scene::teams()[$teamId]->colorText,
        colorOutline: Scene::teams()[$teamId]->colorOutline,
    ), array_keys(Scene::teams())), []);
}

function segmentReport(StandingsWorld $world, int $eventId, DeductionKind $kind, int $tenths = 50, ?int $percent = null): DeductionReport
{
    return resolve(FileDeductionReportAction::class)->execute(Users::actor(Role::Organizer), new DeductionReportData(
        editionId: $world->editionId,
        eventId: $eventId,
        teamId: Scene::BC,
        roundId: null,
        pointsTenths: $tenths,
        guidelineArticle: 'Hiyas M',
        note: 'Five back-up performers joined the talent number, two over the limit.',
        occurredAt: CarbonImmutable::parse('2026-12-13 13:40:00', 'UTC'),
        photos: [PhotoFiles::jpeg()],
        kind: $kind,
        percentHundredths: $percent,
    ));
}

it('files each kind of segment deduction with its amount and audits the kind', function (): void {
    $world = segmentWorld();

    $perJudge = segmentReport($world, SEGMENT_TALENT, DeductionKind::PerJudge, 50);
    $percent = segmentReport($world, SEGMENT_ON_THE_GO, DeductionKind::Percent, 999, 500);

    expect([$perJudge->kind, $perJudge->points_tenths, $perJudge->percent_hundredths])->toBe([DeductionKind::PerJudge, 50, null])
        ->and([$percent->refresh()->kind, $percent->points_tenths, $percent->percent_hundredths])->toBe([DeductionKind::Percent, null, 500])
        ->and($percent->amountText())->toBe('5.00 % of the segment score')
        ->and(AuditLogReader::all('deduction_report.filed')[1]['after'])->toMatchArray(['points_tenths' => null, 'kind' => 'percent', 'percent_hundredths' => 500]);
});

it('refuses a kind that does not fit the target and a percent out of range', function (int $eventId, DeductionKind $kind, ?int $percent, string $message): void {
    $world = segmentWorld();

    expect(fn (): DeductionReport => segmentReport($world, $eventId, $kind, 50, $percent))
        ->toThrow(InvalidDeductionReportException::class, $message);

    expect(DeductionReport::query()->count())->toBe(0);
})->with([
    'points per judge on an event' => [StandingsWorld::BASKETBALL, DeductionKind::PerJudge, null, 'apply only to a pageant segment'],
    'a percent on an event' => [StandingsWorld::BASKETBALL, DeductionKind::Percent, 500, 'apply only to a pageant segment'],
    'points per judge on a segment COA scores' => [SEGMENT_ON_THE_GO, DeductionKind::PerJudge, null, 'apply only to a judged segment'],
    'no percent' => [SEGMENT_ON_THE_GO, DeductionKind::Percent, null, 'from 0.01 to 100 percent'],
    'a percent over one hundred' => [SEGMENT_ON_THE_GO, DeductionKind::Percent, 10001, 'from 0.01 to 100 percent'],
]);

it('applies an approved segment deduction at once without a team deduction and announces the change', function (): void {
    Event::fake([SegmentDeductionsChanged::class]);
    $world = segmentWorld();
    $report = segmentReport($world, SEGMENT_TALENT, DeductionKind::PerJudge);

    resolve(ApproveDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $report->id);

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Approved)
        ->and(DB::table('deductions')->count())->toBe(0)
        ->and(resolve(SegmentDeductions::class)->approvedFor([SEGMENT_TALENT, SEGMENT_ON_THE_GO]))->toEqual([
            SEGMENT_TALENT => [Scene::BC => [new SegmentDeductionData(DeductionKind::PerJudge, 50, 0)]],
        ]);

    Event::assertDispatched(SegmentDeductionsChanged::class, fn (SegmentDeductionsChanged $changed): bool => $changed->segmentEventId === SEGMENT_TALENT);
});

it('refuses a segment deduction once the crown is approved until COA reopens it', function (): void {
    $crown = ResultVersionFactory::new()->forEvent(EventFactory::new()->createOne(['id' => SEGMENT_PAGEANT])->id)->bySystem()->createOne(['state' => VersionState::Approved]);
    $world = segmentWorld($crown->id);
    $report = segmentReport($world, SEGMENT_TALENT, DeductionKind::Fixed);
    $approve = fn (): DeductionReport => resolve(ApproveDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $report->id);

    expect($approve)->toThrow(DeductionReportStateException::class, 'The final ranking of Hiyas: Binibini is approved, so a deduction on Hiyas: Binibini, Talent cannot change. Reopen the final ranking first.');

    ResultVersionFactory::new()->forEvent(SEGMENT_PAGEANT)->bySystem()->numbered(2)->createOne(['state' => VersionState::Reopened, 'reopened_from_id' => $crown->id]);

    expect($approve()->status)->toBe(DeductionReportStatus::Approved);
});

it('returns an approved segment deduction to pending and announces the change', function (): void {
    $world = segmentWorld();
    $report = segmentReport($world, SEGMENT_ON_THE_GO, DeductionKind::Percent, 0, 200);
    resolve(ApproveDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $report->id);
    Event::fake([SegmentDeductionsChanged::class]);

    resolve(ReopenDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $report->id, 'The candidate was excused by the Hiyas committee.');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending)
        ->and(resolve(SegmentDeductions::class)->approvedFor([SEGMENT_ON_THE_GO]))->toBe([]);

    Event::assertDispatched(SegmentDeductionsChanged::class);
});

it('leaves approved segment deductions out of the team deductions when the deliberation starts', function (): void {
    $world = segmentWorld();
    $report = segmentReport($world, SEGMENT_TALENT, DeductionKind::Fixed);
    resolve(ApproveDeductionReportAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId, $report->id);
    $world->events->lock(SEGMENT_PAGEANT, CarbonImmutable::parse('2026-12-14 03:00:00', 'UTC'));

    resolve(StartDeliberationAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId);

    expect(DB::table('deductions')->count())->toBe(0)
        ->and($report->refresh()->status)->toBe(DeductionReportStatus::Approved);
});
