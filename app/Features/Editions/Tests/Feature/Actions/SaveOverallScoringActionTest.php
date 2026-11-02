<?php

declare(strict_types=1);

use App\Features\Editions\Actions\SaveOverallScoringAction;
use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\DTOs\CategoryWeightData;
use App\Features\Editions\DTOs\CategoryWeightInput;
use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\DTOs\SaveOverallScoringData;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Exceptions\InvalidOverallScoringException;
use App\Features\Editions\Exceptions\OverallScoringLockedException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\EditionCategoryWeight;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\Users;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Shared\Authorization\Role;
use Database\Factories\CategoryFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\assertDatabaseCount;

/**
 * @param  array<int, int>  $weights  Weight in hundredths of a percent keyed by category id
 */
function overallScoringInput(int $editionId, OverallScoringMethod $method, array $weights = []): SaveOverallScoringData
{
    $inputs = [];

    foreach ($weights as $categoryId => $hundredths) {
        $inputs[] = new CategoryWeightInput($categoryId, $hundredths);
    }

    return new SaveOverallScoringData($editionId, $method, $inputs);
}

/**
 * @return array{edition: int, sports: int, academic: int}
 */
function overallScoringScene(): array
{
    $edition = EditionFactory::new()->createOne()->id;
    $sports = CategoryFactory::new()->createOne(['name' => 'Sports'])->id;
    $academic = CategoryFactory::new()->createOne(['name' => 'Academic'])->id;

    EventFactory::new()->forEdition($edition)->inCategory($sports)->createOne();

    return ['edition' => $edition, 'sports' => $sports, 'academic' => $academic];
}

it('switches an edition to percentage-based scoring, stores the weights and audits before and after', function (): void {
    $scene = overallScoringScene();
    $actor = Users::actor(Role::SsgOfficer);

    $saved = app(SaveOverallScoringAction::class)->execute($actor, overallScoringInput(
        $scene['edition'],
        OverallScoringMethod::Percentage,
        [$scene['sports'] => 6000, $scene['academic'] => 4000],
    ));

    expect($saved)->toEqual(new OverallScoringData(OverallScoringMethod::Percentage, [
        new CategoryWeightData($scene['sports'], 'Sports', 6000),
        new CategoryWeightData($scene['academic'], 'Academic', 4000),
    ]));
    expect(Edition::query()->findOrFail($scene['edition'])->overall_scoring_method)->toBe(OverallScoringMethod::Percentage);
    expect(EditionCategoryWeight::query()->orderBy('category_id')->pluck('weight')->all())->toBe(['60.00', '40.00']);

    $audit = AuditLogReader::all('edition.updated');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($actor->id)
        ->and($audit[0]['subject_id'])->toBe($scene['edition'])
        ->and($audit[0]['reason'])->toBe('overall scoring replaced')
        ->and(CanonicalJson::of($audit[0]['before']))->toBe(CanonicalJson::of(['overall_scoring' => ['method' => 'accumulated', 'weights' => []]]))
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['overall_scoring' => [
            'method' => 'percentage',
            'weights' => [$scene['sports'] => '60.00', $scene['academic'] => '40.00'],
        ]]));
});

it('recomputes the official and projected standings in the same save', function (): void {
    $scene = overallScoringScene();

    app(SaveOverallScoringAction::class)->execute(Users::actor(Role::SsgOfficer), overallScoringInput(
        $scene['edition'],
        OverallScoringMethod::Percentage,
        [$scene['sports'] => 10000],
    ));

    $official = StandingSnapshot::latestFor($scene['edition'], StandingView::Official);

    expect($official)->not->toBeNull()
        ->and($official?->rows['scoring_method'] ?? null)->toBe('percentage')
        ->and(StandingSnapshot::latestFor($scene['edition'], StandingView::Projected))->not->toBeNull();
});

it('switches back to accumulated points and drops the weights', function (): void {
    $scene = overallScoringScene();
    $action = app(SaveOverallScoringAction::class);
    $actor = Users::actor(Role::SsgOfficer);

    $action->execute($actor, overallScoringInput($scene['edition'], OverallScoringMethod::Percentage, [$scene['sports'] => 10000]));
    $saved = $action->execute($actor, overallScoringInput($scene['edition'], OverallScoringMethod::Accumulated));

    expect($saved)->toEqual(OverallScoringData::accumulated());
    assertDatabaseCount('edition_category_weights', 0);
    expect(app(OverallScoring::class)->forEdition($scene['edition'])->isPercentage())->toBeFalse();
});

it('writes nothing when the same method and weights are saved again', function (): void {
    $scene = overallScoringScene();
    $action = app(SaveOverallScoringAction::class);
    $actor = Users::actor(Role::SsgOfficer);
    $input = overallScoringInput($scene['edition'], OverallScoringMethod::Percentage, [$scene['sports'] => 10000]);

    $action->execute($actor, $input);
    $action->execute($actor, $input);

    expect(AuditLogReader::all('edition.updated'))->toHaveCount(1);
});

it('refuses weights that break a rule', function (string $case, string $message): void {
    $scene = overallScoringScene();

    $weights = match ($case) {
        'under' => [$scene['sports'] => 9999],
        'over' => [$scene['sports'] => 6000, $scene['academic'] => 4001],
        'zero' => [$scene['sports'] => 10000, $scene['academic'] => 0],
        'too large' => [$scene['sports'] => 10001],
        'unknown' => [$scene['sports'] => 5000, 999999 => 5000],
        'missing scored category' => [$scene['academic'] => 10000],
        default => throw new LogicException("Unknown case {$case}."),
    };

    expect(fn (): OverallScoringData => app(SaveOverallScoringAction::class)->execute(
        Users::actor(Role::SsgOfficer),
        overallScoringInput($scene['edition'], OverallScoringMethod::Percentage, $weights),
    ))->toThrow(InvalidOverallScoringException::class, $message);

    assertDatabaseCount('edition_category_weights', 0);
})->with([
    'a total of 99.99' => ['under', 'total 99.99 percent'],
    'a total of 100.01' => ['over', 'total 100.01 percent'],
    'a weight of zero' => ['zero', 'Weight 2 must be a number'],
    'a weight over 100' => ['too large', 'Weight 1 must be a number'],
    'a category from nowhere' => ['unknown', 'names a category that does not exist'],
    'a scored category without a weight' => ['missing scored category', 'Every category with a scored event needs a weight'],
]);

it('refuses the same category twice', function (): void {
    $scene = overallScoringScene();

    expect(fn (): OverallScoringData => app(SaveOverallScoringAction::class)->execute(
        Users::actor(Role::SsgOfficer),
        new SaveOverallScoringData($scene['edition'], OverallScoringMethod::Percentage, [
            new CategoryWeightInput($scene['sports'], 5000),
            new CategoryWeightInput($scene['sports'], 5000),
        ]),
    ))->toThrow(InvalidOverallScoringException::class, 'repeats a category');
});

it('refuses weights for accumulated points', function (): void {
    $scene = overallScoringScene();

    expect(fn (): OverallScoringData => app(SaveOverallScoringAction::class)->execute(
        Users::actor(Role::SsgOfficer),
        overallScoringInput($scene['edition'], OverallScoringMethod::Accumulated, [$scene['sports'] => 10000]),
    ))->toThrow(InvalidOverallScoringException::class, 'take no category weights');
});

it('locks the method and weights once a result of the edition is approved and audits the refused change', function (): void {
    $scene = overallScoringScene();
    EventFactory::new()->forEdition($scene['edition'])->inCategory($scene['sports'])->locked()->createOne();
    $actor = Users::actor(Role::SsgOfficer);

    expect(fn (): OverallScoringData => app(SaveOverallScoringAction::class)->execute(
        $actor,
        overallScoringInput($scene['edition'], OverallScoringMethod::Percentage, [$scene['sports'] => 10000]),
    ))->toThrow(OverallScoringLockedException::class);

    expect(Edition::query()->findOrFail($scene['edition'])->overall_scoring_method)->toBe(OverallScoringMethod::Accumulated);
    assertDatabaseCount('edition_category_weights', 0);
    expect(AuditLogReader::all('edition.updated'))->toBe([]);

    $denied = AuditLogReader::all('auth.denied');

    expect($denied)->toHaveCount(1)
        ->and($denied[0]['actor_id'])->toBe($actor->id)
        ->and($denied[0]['subject_id'])->toBe($scene['edition'])
        ->and($denied[0]['reason'])->toBe('editions.overall_scoring.manage: locked after an approved result');
});

it('still accepts an unchanged save after the lock', function (): void {
    $scene = overallScoringScene();
    EventFactory::new()->forEdition($scene['edition'])->inCategory($scene['sports'])->locked()->createOne();

    $saved = app(SaveOverallScoringAction::class)->execute(
        Users::actor(Role::SsgOfficer),
        overallScoringInput($scene['edition'], OverallScoringMethod::Accumulated),
    );

    expect($saved)->toEqual(OverallScoringData::accumulated());
});

it('refuses every role but an SSG officer and audits the denial', function (Role $role): void {
    $scene = overallScoringScene();

    expect(fn (): OverallScoringData => app(SaveOverallScoringAction::class)->execute(
        Users::actor($role),
        overallScoringInput($scene['edition'], OverallScoringMethod::Percentage, [$scene['sports'] => 10000]),
    ))->toThrow(ForbiddenException::class);

    expect(AuditLogReader::all('auth.denied'))->toHaveCount(1);
    assertDatabaseCount('edition_category_weights', 0);
})->with([Role::JpgAdmin, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('refuses an edition that does not exist', function (): void {
    expect(fn (): OverallScoringData => app(SaveOverallScoringAction::class)->execute(
        Users::actor(Role::SsgOfficer),
        overallScoringInput(999999, OverallScoringMethod::Accumulated),
    ))->toThrow(EditionNotFoundException::class);
});
