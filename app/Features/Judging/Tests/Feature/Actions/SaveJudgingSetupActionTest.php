<?php

declare(strict_types=1);

use App\Features\Judging\Actions\SaveJudgingSetupAction;
use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\SaveJudgingSetupData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Events\TabulationBlocked;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\InvalidJudgingSetupException;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Models\Tabulation;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Problems;
use App\Features\Judging\Tests\Support\Scene;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Database\Factories\EventFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

/**
 * @param  array<string, mixed>  $changes
 */
function judgingSetupInput(Scene $scene, array $changes = []): SaveJudgingSetupData
{
    $criteria = [];

    foreach (Criterion::query()->where('judging_setup_id', $scene->setupId)->orderBy('sequence')->get() as $criterion) {
        $criteria[] = ['id' => $criterion->id, 'name' => $criterion->name, 'weight' => FixedPoint::toText($criterion->weightHundredths(), FixedPoint::HUNDREDTHS)];
    }

    return SaveJudgingSetupData::fromForm($scene->eventId, [
        'method' => 'average',
        'scale_min' => '0',
        'scale_max' => '10',
        'scale_step' => '0.5',
        'criteria' => $criteria,
        ...$changes,
    ]);
}

it('saves the method, the scale and the criteria of a judged event and audits the change', function (): void {
    $scene = JudgingWorld::scene(method: JudgeMethod::Unset, configured: false);
    $actor = JudgingWorld::organizer();

    $saved = resolve(SaveJudgingSetupAction::class)->execute($actor, SaveJudgingSetupData::fromForm($scene->eventId, [
        'method' => 'average',
        'scale_min' => '0',
        'scale_max' => '10',
        'scale_step' => '0.5',
        'criteria' => [
            ['name' => 'Stage presence', 'weight' => '30'],
            ['name' => 'Technique', 'weight' => '40'],
            ['name' => 'Audience impact', 'weight' => '30'],
        ],
    ]));

    expect($saved->method)->toBe(JudgeMethod::Average);
    expect($saved->scale?->minThousandths)->toBe(0);
    expect($saved->scale?->maxThousandths)->toBe(10000);
    expect($saved->scale?->stepThousandths)->toBe(500);
    expect(array_map(static fn (CriterionData $criterion): array => [$criterion->name, $criterion->weightHundredths, $criterion->sequence], $saved->criteria))->toBe([
        ['Stage presence', 3000, 1],
        ['Technique', 4000, 2],
        ['Audience impact', 3000, 3],
    ]);
    expect(JudgingSetup::query()->sole()->method)->toBe(JudgeMethod::Average);

    $rows = AuditRows::all('judging.setup_updated');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_type'])->toBe('user');
    expect($rows[0]['actor_id'])->toBe($actor->id);
    expect($rows[0]['subject_type'])->toBe('judging_setup');
    expect($rows[0]['subject_id'])->toBe($scene->setupId);
    expect($rows[0]['edition_id'])->toBe($scene->editionId);

    $beforeKeys = array_keys($rows[0]['before'] ?? []);
    sort($beforeKeys);
    expect($beforeKeys)->toBe(['criteria', 'method', 'scale']);
    expect($rows[0]['after']['method'] ?? null)->toBe('average');
    expect(CanonicalJson::of($rows[0]['after']['scale'] ?? null))->toBe(CanonicalJson::of(['min' => '0', 'max' => '10', 'step' => '0.5']));
});

it('scores out of the weight with the maximum set aside and audits the switch', function (): void {
    $scene = JudgingWorld::scene();

    $saved = resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['score_out_of_weight' => true, 'scale_max' => null]));

    expect($saved->scale?->isScoredOutOfWeight)->toBeTrue();
    expect($saved->scale?->maxThousandths)->toBe(100000);
    expect(JudgingSetup::query()->findOrFail($scene->setupId)->score_out_of_weight)->toBeTrue();

    $rows = AuditRows::all('judging.setup_updated');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['before']['score_out_of_weight'] ?? null)->toBeFalse();
    expect($rows[0]['after']['score_out_of_weight'] ?? null)->toBeTrue();
});

it('refuses a weight that is not a multiple of the score increment when scoring out of the weight', function (): void {
    $scene = JudgingWorld::scene(configured: false);

    $exception = Thrown::by(fn () => resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), SaveJudgingSetupData::fromForm($scene->eventId, [
        'method' => 'average',
        'scale_min' => '0',
        'scale_step' => '0.5',
        'score_out_of_weight' => true,
        'criteria' => [
            ['name' => 'Stage presence', 'weight' => '33.34'],
            ['name' => 'Technique', 'weight' => '33.33'],
            ['name' => 'Audience impact', 'weight' => '33.33'],
        ],
    ])), InvalidJudgingSetupException::class);

    expect(Problems::errors($exception))->toBe([
        'criteria.0.weight' => ['Stage presence weight 33.34 is not a multiple of the score increment 0.5.'],
        'criteria.1.weight' => ['Technique weight 33.33 is not a multiple of the score increment 0.5.'],
        'criteria.2.weight' => ['Audience impact weight 33.33 is not a multiple of the score increment 0.5.'],
    ]);
});

it('allows any weight with two decimals when the increment is 0.01 and scores are out of the weight', function (): void {
    $scene = JudgingWorld::scene(configured: false);

    $saved = resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), SaveJudgingSetupData::fromForm($scene->eventId, [
        'method' => 'average',
        'scale_min' => '0',
        'scale_step' => '0.01',
        'score_out_of_weight' => true,
        'criteria' => [
            ['name' => 'Stage presence', 'weight' => '33.34'],
            ['name' => 'Technique', 'weight' => '66.66'],
        ],
    ]));

    expect($saved->scale?->isScoredOutOfWeight)->toBeTrue();
});

it('freezes the switch to scores out of the weight once a judge has saved a score', function (): void {
    $scene = JudgingWorld::scene();
    JudgingWorld::fillScores($scene, $scene->seat(), $scene->roundId());

    $exception = Thrown::by(fn () => resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['score_out_of_weight' => true])), InvalidJudgingSetupException::class);

    expect(Problems::errors($exception))->toBe(['scale' => ['Scores already exist for this event, so the scale and the criteria can no longer change.']]);
    expect(JudgingSetup::query()->findOrFail($scene->setupId)->score_out_of_weight)->toBeFalse();
});

it('refuses weights that do not total 100 with the documented message', function (string $weights, string $message): void {
    $scene = JudgingWorld::scene();
    $rows = array_map(static fn (string $weight, int $index): array => ['name' => "Criterion {$index}", 'weight' => $weight], explode(',', $weights), array_keys(explode(',', $weights)));

    $exception = Thrown::by(fn () => resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['criteria' => $rows])), InvalidJudgingSetupException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
    expect($exception->problemDetail())->toBe($message);
    expect(Problems::errors($exception))->toBe(['criteria' => [$message]]);
    expect(AuditRows::count('judging.setup_updated'))->toBe(0);
    expect(Criterion::query()->count())->toBe(3);
})->with([
    'ninety' => ['30,40,20', 'Weights total 90, expected 100'],
    'a hundred and one cent' => ['30,40,30.01', 'Weights total 100.01, expected 100'],
    'a hundred and ten' => ['50,60', 'Weights total 110, expected 100'],
    'half' => ['25.5,24.5', 'Weights total 50, expected 100'],
]);

it('refuses an invalid scale, criterion or id with field errors and writes nothing', function (array $changes, string $field): void {
    /** @var array<string, mixed> $changes */
    $scene = JudgingWorld::scene(method: JudgeMethod::Unset, configured: false);

    $exception = Thrown::by(fn () => resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, [
        'criteria' => [['name' => 'Only', 'weight' => '100']],
        ...$changes,
    ])), InvalidJudgingSetupException::class);

    expect(array_keys(Problems::errors($exception)))->toContain($field);
    expect(Criterion::query()->count())->toBe(0);
    expect(JudgingSetup::query()->sole()->method)->toBe(JudgeMethod::Unset);
})->with([
    'a scale that does not start at zero' => [['scale_min' => '1'], 'scale_min'],
    'a maximum equal to the minimum' => [['scale_max' => '0'], 'scale_max'],
    'a maximum beyond the column' => [['scale_max' => '100000'], 'scale_max'],
    'a step of zero' => [['scale_step' => '0'], 'scale_step'],
    'a step with too many decimals' => [['scale_step' => '0.0005'], 'scale'],
    'a missing scale' => [['scale_max' => ''], 'scale'],
    'no criteria' => [['criteria' => []], 'criteria'],
    'a nameless criterion' => [['criteria' => [['name' => '  ', 'weight' => '100']]], 'criteria.0.name'],
    'a weight of zero' => [['criteria' => [['name' => 'Zero', 'weight' => '0']]], 'criteria.0.weight'],
    'a weight above one hundred' => [['criteria' => [['name' => 'Big', 'weight' => '100.01']]], 'criteria.0.weight'],
    'a weight that is not a number' => [['criteria' => [['name' => 'Word', 'weight' => 'heavy']]], 'criteria.0.weight'],
    'the same criterion twice' => [['criteria' => [['id' => 5, 'name' => 'A', 'weight' => '50'], ['id' => 5, 'name' => 'B', 'weight' => '50']]], 'criteria.1.id'],
]);

it('refuses a criterion id that belongs to another event', function (): void {
    $scene = JudgingWorld::scene();
    $other = JudgingWorld::scene(handlePrefix: 'OTH');

    $exception = Thrown::by(
        fn () => resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['criteria' => [['id' => $other->criterionIds[0], 'name' => 'Stolen', 'weight' => '100']]])),
        InvalidJudgingSetupException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['criteria.0.id']);
    expect(Criterion::query()->where('judging_setup_id', $other->setupId)->count())->toBe(3);
});

it('lets only the SSG officer and the JPG administrator save the setup', function (Role $role, bool $allowed): void {
    $scene = JudgingWorld::scene();
    $actor = JudgingWorld::user($role);

    if ($allowed) {
        expect(resolve(SaveJudgingSetupAction::class)->execute($actor, judgingSetupInput($scene, ['method' => 'trimmed_mean']))->method)->toBe(JudgeMethod::TrimmedMean);

        return;
    }

    $exception = Thrown::by(fn () => resolve(SaveJudgingSetupAction::class)->execute($actor, judgingSetupInput($scene, ['method' => 'trimmed_mean'])), ForbiddenException::class);

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    expect(JudgingSetup::query()->sole()->method)->toBe(JudgeMethod::Average);
    expect(AuditRows::count('auth.denied'))->toBe(1);
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, true],
    'tabulator' => [Role::Tabulator, false],
    'publication' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses an event that is not judged', function (): void {
    $scene = JudgingWorld::scene();
    $plain = EventFactory::new()->forEdition($scene->editionId)->createOne();

    $exception = Thrown::by(
        fn () => resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), SaveJudgingSetupData::fromForm($plain->id, ['method' => 'average'])),
        InvalidJudgingActionException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
});

it('writes nothing when nothing changed', function (): void {
    $scene = JudgingWorld::scene();

    $saved = resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene));

    expect($saved->method)->toBe(JudgeMethod::Average);
    expect(AuditRows::count('judging.setup_updated'))->toBe(0);
});

it('reorders, renames, adds and removes criteria before any score exists', function (): void {
    $scene = JudgingWorld::scene();
    [$first, $second, $third] = $scene->criterionIds;

    $saved = resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['criteria' => [
        ['id' => $third, 'name' => 'Audience', 'weight' => '20'],
        ['id' => $first, 'name' => 'Stage', 'weight' => '30'],
        ['name' => 'Costume', 'weight' => '50'],
    ]]));

    expect(array_map(static fn (CriterionData $criterion): array => [$criterion->id === $third, $criterion->name, $criterion->weightHundredths, $criterion->sequence], $saved->criteria))->toBe([
        [true, 'Audience', 2000, 1],
        [false, 'Stage', 3000, 2],
        [false, 'Costume', 5000, 3],
    ]);
    expect(Criterion::query()->whereKey($second)->exists())->toBeFalse();
    expect(Criterion::query()->where('judging_setup_id', $scene->setupId)->count())->toBe(3);
});

it('swaps the sequence of two criteria without breaking the unique key', function (): void {
    $scene = JudgingWorld::scene(weightsHundredths: [5000, 5000]);
    [$first, $second] = $scene->criterionIds;

    $saved = resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['criteria' => [
        ['id' => $second, 'name' => 'Technique', 'weight' => '50'],
        ['id' => $first, 'name' => 'Stage presence', 'weight' => '50'],
    ]]));

    expect(array_map(static fn (CriterionData $criterion): int => $criterion->id, $saved->criteria))->toBe([$second, $first]);
});

it('keeps the scale and the criteria once a judge has saved a score but still lets the method change', function (): void {
    $scene = JudgingWorld::scene();
    JudgingWorld::fillScores($scene, $scene->seat(), $scene->roundId());

    $exception = Thrown::by(fn () => resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['scale_max' => '20'])), InvalidJudgingSetupException::class);

    expect(Problems::errors($exception))->toBe(['scale' => ['Scores already exist for this event, so the scale and the criteria can no longer change.']]);

    Thrown::by(
        fn () => resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['criteria' => [['name' => 'Only', 'weight' => '100']]])),
        InvalidJudgingSetupException::class,
    );

    $saved = resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['method' => 'rank_sum']));

    expect($saved->method)->toBe(JudgeMethod::RankSum);
    expect(DB::table('judging_setups')->where('id', $scene->setupId)->value('scale_max'))->not->toBeNull();
});

it('tabulates the rounds that waited for a method as soon as one that works is set', function (): void {
    $scene = JudgingWorld::scene(method: JudgeMethod::Unset);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);

    expect(Tabulation::query()->count())->toBe(0);

    resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene));

    expect(Tabulation::query()->count())->toBe(1);
    expect(JudgingFlow::versions($scene))->toHaveCount(1);
});

it('tabulates a tabulated round again when the method changes, so COA gets the new ranking', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);

    expect(Tabulation::query()->count())->toBe(1);

    resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['method' => 'rank_sum']));

    $latest = Tabulation::query()->orderByDesc('id')->firstOrFail();
    $versions = JudgingFlow::versions($scene);

    expect(Tabulation::query()->count())->toBe(2);
    expect($latest->method)->toBe(JudgeMethod::RankSum);
    expect(array_map(static fn (ResultVersionData $version): ?string => $version->remarks, $versions))->toContain('Tabulated from 3 judges by the rank sum method.');
});

it('does not tabulate when the method set still does not work', function (): void {
    $scene = JudgingWorld::scene(method: JudgeMethod::Unset);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    Event::fake([TabulationBlocked::class]);

    resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), judgingSetupInput($scene, ['method' => 'trimmed_mean']));

    expect(Tabulation::query()->count())->toBe(0);
    Event::assertNotDispatched(TabulationBlocked::class);
});
