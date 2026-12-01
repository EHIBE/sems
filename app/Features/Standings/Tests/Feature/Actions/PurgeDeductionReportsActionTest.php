<?php

declare(strict_types=1);

use App\Features\Editions\Actions\ResetRehearsalEditionAction;
use App\Features\Standings\Actions\PurgeDeductionReportsAction;
use App\Features\Standings\Actions\PurgeStandingsAction;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\DeductionReportPhoto;
use App\Shared\Authorization\ActorData;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Database\Factories\DeductionFactory;
use Database\Factories\DeductionReportFactory;
use Database\Factories\DeductionReportPhotoFactory;
use Database\Factories\DeliberationFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
});

function reportWithPhoto(int $editionId): DeductionReport
{
    $report = DeductionReportFactory::new()->createOne(['edition_id' => $editionId, 'event_id' => EventFactory::new()->forEdition($editionId)->createOne()->id]);
    $photo = DeductionReportPhotoFactory::new()->createOne(['deduction_report_id' => $report->id]);
    Storage::disk('local')->put($photo->path, 'jpeg-bytes');

    return $report;
}

it('deletes the reports of the edition, their photos and their files, and nothing else', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();
    $real = EditionFactory::new()->real()->createOne();
    $purged = reportWithPhoto($rehearsal->id);
    $path = $purged->photos->sole()->path;
    $kept = reportWithPhoto($real->id);

    app(PurgeDeductionReportsAction::class)->execute($rehearsal->id);

    expect(DeductionReport::query()->pluck('id')->all())->toBe([$kept->id])
        ->and(DeductionReportPhoto::query()->pluck('deduction_report_id')->all())->toBe([$kept->id]);

    Storage::disk('local')->assertMissing($path);
    Storage::disk('local')->assertExists($kept->photos->sole()->path);
});

it('clears an applied report and its deduction in one rehearsal reset', function (): void {
    $edition = EditionFactory::new()->rehearsal()->createOne();
    $report = reportWithPhoto($edition->id);
    $deliberation = DeliberationFactory::new()->createOne(['edition_id' => $edition->id]);
    DeductionFactory::new()->in($deliberation, $report->event_id, $report->team_id)->createOne(['deduction_report_id' => $report->id]);

    resolve(ResetRehearsalEditionAction::class)->execute(ActorData::system(), $edition->id);

    expect(DeductionReport::query()->count())->toBe(0)
        ->and(Deduction::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('runs right after the standings purger that deletes the deductions', function (): void {
    $order = static fn (RehearsalPurger $purger): int => new ReflectionClass($purger)->getAttributes(PurgeOrder::class)[0]->newInstance()->position;
    $purgers = [];

    foreach (app()->tagged(RehearsalPurger::class) as $purger) {
        $purgers[] = is_object($purger) ? $purger::class : '';
    }

    expect($purgers)->toContain(PurgeDeductionReportsAction::class)
        ->and($order(resolve(PurgeDeductionReportsAction::class)))->toBeGreaterThan($order(new PurgeStandingsAction));
});
