<?php

declare(strict_types=1);

use App\Features\Standings\Actions\FileDeductionReportAction;
use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\Actions\UpdateDeductionReportAction;
use App\Features\Standings\Actions\WithdrawDeductionReportAction;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Events\DeductionReported;
use App\Features\Standings\Exceptions\DeductionReportStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidDeductionReportException;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\DeductionReportPhoto;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FailingAuditRecorder;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Features\Submissions\Tests\Support\PhotoFiles;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Media\PhotoTooLargeException;
use App\Shared\Media\UnsupportedPhotoException;
use Carbon\CarbonImmutable;
use Database\Factories\RoundFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\assertDatabaseCount;

const REPORT_NOTE = 'The team practised in the covered court at 9:40 PM, past the 9:00 PM curfew.';

beforeEach(function (): void {
    Storage::fake('local');
    FrozenClock::at('2026-12-14 04:00:00');
});

/**
 * @param  list<string>|null  $photos
 */
function deductionReportInput(
    StandingsWorld $world,
    int $teamId = Scene::BC,
    int $tenths = 50,
    ?array $photos = null,
    int $eventId = StandingsWorld::BASKETBALL,
    ?int $roundId = null,
    string $article = 'Art. IV, Sec. 2',
    string $note = REPORT_NOTE,
    string $occurredAt = '2026-12-13 13:40:00',
): DeductionReportData {
    return new DeductionReportData(
        editionId: $world->editionId,
        eventId: $eventId,
        teamId: $teamId,
        roundId: $roundId,
        pointsTenths: $tenths,
        guidelineArticle: $article,
        note: $note,
        occurredAt: CarbonImmutable::parse($occurredAt, 'UTC'),
        photos: $photos ?? [PhotoFiles::jpeg()],
    );
}

function fileReport(ActorData $organizer, StandingsWorld $world, ?DeductionReportData $data = null): DeductionReport
{
    return resolve(FileDeductionReportAction::class)->execute($organizer, $data ?? deductionReportInput($world));
}

it('files a pending report with its photos, audits it and announces it without touching the standings', function (): void {
    Event::fake([DeductionReported::class]);
    $world = StandingsWorld::forDeliberation();
    $organizer = Users::actor(Role::Organizer);
    $snapshots = DB::table('standing_snapshots')->count();

    $report = fileReport($organizer, $world, deductionReportInput($world, photos: [PhotoFiles::jpeg(), PhotoFiles::webp()], article: '  Art. IV, Sec. 2  '));
    $audit = AuditLogReader::all('deduction_report.filed');

    expect($report->status)->toBe(DeductionReportStatus::Pending)
        ->and($report->guideline_article)->toBe('Art. IV, Sec. 2')
        ->and($report->filed_by)->toBe($organizer->id)
        ->and($report->photos)->toHaveCount(2)
        ->and($report->photos->pluck('mime')->all())->toBe(['image/jpeg', 'image/webp'])
        ->and(DB::table('standing_snapshots')->count())->toBe($snapshots)
        ->and(DB::table('deductions')->count())->toBe(0)
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of([
            'event_id' => StandingsWorld::BASKETBALL,
            'team_id' => Scene::BC,
            'round_id' => null,
            'points_tenths' => 50,
            'guideline_article' => 'Art. IV, Sec. 2',
            'photos' => 2,
            'status' => 'pending',
        ]));

    foreach ($report->photos as $photo) {
        Storage::disk('local')->assertExists($photo->path);
        expect($photo->path)->toStartWith('deductions/evidence/'.$world->editionId.'/');
    }

    Event::assertDispatched(DeductionReported::class, fn (DeductionReported $event): bool => $event->deductionReportId === $report->id && $event->pointsTenths === 50);
});

it('files a report for a round of the event', function (): void {
    $world = StandingsWorld::forDeliberation();
    $roundId = RoundFactory::new()->forEvent(StandingsWorld::BASKETBALL)->createOne()->id;

    $report = fileReport(Users::actor(Role::Organizer), $world, deductionReportInput($world, roundId: $roundId));

    expect($report->round_id)->toBe($roundId);
});

it('refuses an invalid report and stores nothing', function (Closure $file, string $exception, string $message): void {
    $world = StandingsWorld::forDeliberation();

    expect(fn (): mixed => $file(Users::actor(Role::Organizer), $world))->toThrow($exception, $message);

    assertDatabaseCount('deduction_reports', 0);
    assertDatabaseCount('deduction_report_photos', 0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'zero points' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, tenths: 0)), InvalidDeductionReportException::class, 'more than 0'],
    'negative points' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, tenths: -5)), InvalidDeductionReportException::class, 'more than 0'],
    'too many points' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, tenths: 100001)), InvalidDeductionReportException::class, 'at most'],
    'no photo' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, photos: [])), InvalidDeductionReportException::class, 'from 1 to 3'],
    'four photos' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, photos: array_fill(0, 4, PhotoFiles::jpeg()))), InvalidDeductionReportException::class, 'from 1 to 3'],
    'an empty article' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, article: '   ')), InvalidDeductionReportException::class, 'guideline article must have from 1 to 100'],
    'a long article' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, article: str_repeat('a', 101))), InvalidDeductionReportException::class, 'from 1 to 100'],
    'an article on two lines' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, article: "Art. IV\nSec. 2")), InvalidDeductionReportException::class, 'control characters'],
    'a short note' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, note: 'Too short.')), InvalidDeductionReportException::class, 'note must have from 20 to 1000'],
    'a long note' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, note: str_repeat('a', 1001))), InvalidDeductionReportException::class, 'from 20 to 1000'],
    'a future infraction' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, occurredAt: '2026-12-14 04:00:01')), InvalidDeductionReportException::class, 'future'],
    'a team without an entry' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, teamId: 99)), InvalidDeductionReportException::class, 'no entry'],
    'an unknown event' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, eventId: 999)), InvalidDeductionReportException::class, 'scored event of the current edition'],
    'a round of another event' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, roundId: RoundFactory::new()->forEvent(StandingsWorld::CHESS)->createOne()->id)), InvalidDeductionReportException::class, 'not a round of that event'],
    'a text file renamed as a photo' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, photos: [PhotoFiles::phpScript()])), UnsupportedPhotoException::class, 'not a JPEG or WebP'],
    'an oversized photo' => [fn (ActorData $organizer, StandingsWorld $world): DeductionReport => fileReport($organizer, $world, deductionReportInput($world, photos: [PhotoFiles::oversized()])), PhotoTooLargeException::class, ''],
]);

it('refuses an event of another edition, an unscored event and a segment', function (?int $editionId, bool $scored, ?int $parentEventId): void {
    $world = StandingsWorld::forDeliberation();
    $world->scoredEvent(201, 'Mystery event', scored: $scored, editionId: $editionId, parentEventId: $parentEventId);

    expect(fn (): DeductionReport => fileReport(Users::actor(Role::Organizer), $world, deductionReportInput($world, eventId: 201)))
        ->toThrow(InvalidDeductionReportException::class, 'scored event of the current edition');
})->with([
    'another edition' => [999999, true, null],
    'an unscored event' => [null, false, null],
    'a pageant segment' => [null, true, StandingsWorld::BASKETBALL],
]);

it('deletes the stored photos when the write rolls back', function (): void {
    $world = StandingsWorld::forDeliberation();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn (): DeductionReport => fileReport(Users::actor(Role::Organizer), $world, deductionReportInput($world, photos: [PhotoFiles::jpeg(), PhotoFiles::jpeg()])))->toThrow(RuntimeException::class);

    assertDatabaseCount('deduction_reports', 0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('refuses every role but SSG and writes an auth.denied row', function (Role $role): void {
    $world = StandingsWorld::forDeliberation();

    expect(fn (): DeductionReport => fileReport(Users::actor($role), $world))->toThrow(ForbiddenException::class);

    assertDatabaseCount('deduction_reports', 0);
    expect(AuditLogReader::all('auth.denied')[0]['reason'])->toBe('standings.report_deduction');
})->with([Role::Admin, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('refuses a judge', function (): void {
    $world = StandingsWorld::forDeliberation();

    expect(fn (): DeductionReport => fileReport(Users::judge(), $world))->toThrow(ForbiddenException::class);
});

it('keeps filing open in the deliberation and closes it once finalized or outside an active edition', function (): void {
    $world = StandingsWorld::forDeliberation();
    $organizer = Users::actor(Role::Organizer);
    $tabulator = Users::actor(Role::Tabulator);

    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    fileReport($organizer, $world);

    DeductionReport::query()->update(['status' => DeductionReportStatus::Withdrawn]);
    resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'COA read every deduction aloud and agreed.');

    expect(fn (): DeductionReport => fileReport($organizer, $world))->toThrow(DeductionReportStateException::class, 'before the final deliberation is finalized');
});

it('refuses a report outside an active edition', function (string $status): void {
    $world = StandingsWorld::forDeliberation();
    DB::table('editions')->where('id', $world->editionId)->update(['status' => $status]);

    expect(fn (): DeductionReport => fileReport(Users::actor(Role::Organizer), $world))->toThrow(DeductionReportStateException::class, 'edition is active');
})->with(['draft', 'closed']);

it('lets SSG edit its own pending report and replace the photos', function (): void {
    $world = StandingsWorld::forDeliberation();
    $organizer = Users::actor(Role::Organizer);
    $report = fileReport($organizer, $world);
    $oldPath = $report->photos->sole()->path;

    $updated = resolve(UpdateDeductionReportAction::class)->execute($organizer, $report->id, deductionReportInput($world, teamId: Scene::CEAT, tenths: 25, photos: [PhotoFiles::webp()]));
    $audit = AuditLogReader::all('deduction_report.updated');

    expect($updated->team_id)->toBe(Scene::CEAT)
        ->and($updated->points_tenths)->toBe(25)
        ->and($updated->status)->toBe(DeductionReportStatus::Pending)
        ->and(DeductionReportPhoto::query()->where('deduction_report_id', $report->id)->pluck('mime')->all())->toBe(['image/webp'])
        ->and($audit[0]['before']['team_id'] ?? null)->toBe(Scene::BC)
        ->and($audit[0]['after']['photos_replaced'] ?? null)->toBeTrue();

    Storage::disk('local')->assertMissing($oldPath);
});

it('keeps the photos when an edit attaches none', function (): void {
    $world = StandingsWorld::forDeliberation();
    $organizer = Users::actor(Role::Organizer);
    $report = fileReport($organizer, $world);

    resolve(UpdateDeductionReportAction::class)->execute($organizer, $report->id, deductionReportInput($world, tenths: 30, photos: []));

    expect($report->photos()->count())->toBe(1);
    Storage::disk('local')->assertExists($report->photos->sole()->path);
});

it('lets SSG withdraw its own pending report once', function (): void {
    $world = StandingsWorld::forDeliberation();
    $organizer = Users::actor(Role::Organizer);
    $report = fileReport($organizer, $world);
    $withdraw = resolve(WithdrawDeductionReportAction::class);

    expect($withdraw->execute($organizer, $world->editionId, $report->id)->status)->toBe(DeductionReportStatus::Withdrawn)
        ->and(AuditLogReader::all('deduction_report.withdrawn'))->toHaveCount(1)
        ->and(fn (): DeductionReport => $withdraw->execute($organizer, $world->editionId, $report->id))->toThrow(DeductionReportStateException::class, 'already withdrawn')
        ->and(fn (): DeductionReport => resolve(UpdateDeductionReportAction::class)->execute($organizer, $report->id, deductionReportInput($world)))->toThrow(DeductionReportStateException::class, 'already withdrawn');
});

it('hides another officer report and a report of another edition behind one answer', function (): void {
    $world = StandingsWorld::forDeliberation();
    $report = fileReport(Users::actor(Role::Organizer), $world);
    $other = Users::actor(Role::Organizer);

    expect(fn (): DeductionReport => resolve(WithdrawDeductionReportAction::class)->execute($other, $world->editionId, $report->id))->toThrow(InvalidDeductionReportException::class, 'was not found')
        ->and(fn (): DeductionReport => resolve(UpdateDeductionReportAction::class)->execute($other, $report->id, deductionReportInput($world)))->toThrow(InvalidDeductionReportException::class, 'was not found')
        ->and(fn (): DeductionReport => resolve(WithdrawDeductionReportAction::class)->execute($other, $world->editionId, 999999))->toThrow(InvalidDeductionReportException::class, 'was not found');

    expect($report->refresh()->status)->toBe(DeductionReportStatus::Pending);
});

it('never lets a pending report change any view of the standings', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);
    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    $before = DB::table('standing_snapshots')->where('view', StandingView::Projected->value)->count();

    fileReport(Users::actor(Role::Organizer), $world, deductionReportInput($world, tenths: 100));

    expect(DB::table('standing_snapshots')->where('view', StandingView::Projected->value)->count())->toBe($before);
});

it('keeps a hostile article and note as plain text', function (): void {
    $world = StandingsWorld::forDeliberation();

    $report = fileReport(Users::actor(Role::Organizer), $world, deductionReportInput($world, article: '<img src=x onerror=alert(1)>', note: '<script>alert(1)</script> practised after curfew.'));

    expect($report->refresh()->guideline_article)->toBe('<img src=x onerror=alert(1)>')
        ->and($report->note)->toBe('<script>alert(1)</script> practised after curfew.');
});
