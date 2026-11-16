<?php

declare(strict_types=1);

use App\Features\Judging\Actions\EnterJudgeScoresForAbsentJudgeAction;
use App\Features\Judging\Actions\PurgeJudgingAction;
use App\Features\Judging\DTOs\EnterScoresData;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgeTallyPhoto;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Models\Tabulation;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Scene;
use App\Features\Judging\Tests\Support\TallyPhotos;
use Database\Factories\EditionFactory;
use Database\Factories\UnlockRequestFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
    Storage::fake('local');
});

function judgingFullScene(int $editionId, string $prefix): Scene
{
    $scene = JudgingWorld::scene(editionId: $editionId, handlePrefix: $prefix);

    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8000, 7000]);
    JudgingFlow::scoreAndLock($scene, $scene->seat(1), $scene->roundId(), [9000, 8000, 7000]);
    resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute(
        JudgingWorld::tabulator(),
        new EnterScoresData($scene->seat(2)->assignmentId, $scene->roundId(), $scene->scoresPerEntry([9000, 8000, 7000]), 'The paper tally is attached.', TallyPhotos::jpeg()),
    );
    UnlockRequestFactory::new()->forAssignment($scene->seat(0)->assignmentId)->forRound($scene->roundId())->createOne();

    return $scene;
}

it('deletes the scores, locks, tabulations, tally photos and unlock requests of the edition and keeps the scenario', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->draft()->createOne()->id;
    $scene = judgingFullScene($rehearsal, 'REH');
    $photoPath = JudgeTallyPhoto::query()->sole()->path;
    Storage::disk('local')->assertExists($photoPath);

    expect(Tabulation::query()->count())->toBe(1);

    resolve(PurgeJudgingAction::class)->execute($rehearsal);

    expect(JudgeScore::query()->count())->toBe(0);
    expect(JudgeRoundLock::query()->count())->toBe(0);
    expect(Tabulation::query()->count())->toBe(0);
    expect(JudgeTallyPhoto::query()->count())->toBe(0);
    expect(UnlockRequest::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($photoPath);

    expect(JudgingSetup::query()->whereKey($scene->setupId)->exists())->toBeTrue();
    expect(Criterion::query()->where('judging_setup_id', $scene->setupId)->count())->toBe(3);
    expect(JudgeAssignment::query()->where('judging_setup_id', $scene->setupId)->count())->toBe(3);
    expect(Judge::query()->count())->toBe(3);
});

it('leaves the judging data of other editions alone', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->draft()->createOne()->id;
    judgingFullScene($rehearsal, 'REH');
    $real = judgingFullScene(JudgingWorld::activeEdition(), 'REA');

    resolve(PurgeJudgingAction::class)->execute($rehearsal);

    expect(JudgeScore::query()->count())->toBe(27);
    expect(JudgeRoundLock::query()->count())->toBe(3);
    expect(Tabulation::query()->count())->toBe(1);
    expect(JudgeTallyPhoto::query()->count())->toBe(1);
    expect(UnlockRequest::query()->count())->toBe(1);
    expect(JudgeRoundLock::query()->where('round_id', $real->roundId())->count())->toBe(3);
});

it('does nothing for an edition without judged events', function (): void {
    $empty = EditionFactory::new()->rehearsal()->draft()->createOne()->id;
    judgingFullScene(JudgingWorld::activeEdition(), 'REA');

    resolve(PurgeJudgingAction::class)->execute($empty);

    expect(JudgeScore::query()->count())->toBe(27);
});

it('removes the tally photos only after the surrounding transaction commits', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->draft()->createOne()->id;
    judgingFullScene($rehearsal, 'REH');
    $photoPath = JudgeTallyPhoto::query()->sole()->path;

    DB::transaction(function () use ($rehearsal, $photoPath): void {
        resolve(PurgeJudgingAction::class)->execute($rehearsal);

        expect(JudgeTallyPhoto::query()->count())->toBe(0);
        Storage::disk('local')->assertExists($photoPath);
    });

    Storage::disk('local')->assertMissing($photoPath);
});

it('keeps the tally photos when a later step rolls the purge back with the rows', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->draft()->createOne()->id;
    judgingFullScene($rehearsal, 'REH');
    $photoPath = JudgeTallyPhoto::query()->sole()->path;

    $attempt = fn (): mixed => DB::transaction(function () use ($rehearsal): void {
        resolve(PurgeJudgingAction::class)->execute($rehearsal);

        throw new RuntimeException('A later purger failed.');
    });

    expect($attempt)->toThrow(RuntimeException::class, 'A later purger failed.');
    expect(JudgeTallyPhoto::query()->count())->toBe(1)
        ->and(JudgeScore::query()->count())->toBe(27)
        ->and(Tabulation::query()->count())->toBe(1);
    Storage::disk('local')->assertExists($photoPath);
});
