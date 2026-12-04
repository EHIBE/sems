<?php

declare(strict_types=1);

use App\Features\Coverage\Contracts\CoverageBoard;
use App\Features\Coverage\Enums\EditorialStatus;
use App\Features\Coverage\Tests\Support\CoverageWorld;
use App\Features\Submissions\Tests\Support\QueryCounter;
use Database\Factories\CoverageAssignmentFactory;
use Database\Factories\PublicationStaffFactory;
use Database\Factories\RoundEditorialStatusFactory;
use Illuminate\Support\Facades\DB;

it('reads Pending with nobody assigned for a round with no rows', function (): void {
    $roundId = CoverageWorld::round(CoverageWorld::edition());

    $coverage = resolve(CoverageBoard::class)->forRounds([$roundId])[$roundId];

    expect($coverage->status)->toBe(EditorialStatus::Pending)
        ->and($coverage->writers)->toBe([])
        ->and($coverage->photojournalists)->toBe([])
        ->and($coverage->postUrl)->toBeNull()
        ->and($coverage->isCovered())->toBeFalse()
        ->and(resolve(CoverageBoard::class)->forRounds([]))->toBe([]);
});

it('lists writers and photojournalists by name and the editorial status', function (): void {
    $editionId = CoverageWorld::edition();
    $roundId = CoverageWorld::round($editionId);
    $zed = PublicationStaffFactory::new()->forEdition($editionId)->writer()->createOne(['name' => 'Zed']);
    $amy = PublicationStaffFactory::new()->forEdition($editionId)->writer()->createOne(['name' => 'Amy']);
    $photo = PublicationStaffFactory::new()->forEdition($editionId)->photojournalist()->createOne(['name' => 'Pia']);

    foreach ([$zed, $amy, $photo] as $staff) {
        CoverageAssignmentFactory::new()->forRound($roundId)->forStaff($staff->id)->createOne();
    }

    RoundEditorialStatusFactory::new()->forRound($roundId)->posted()->createOne();

    $coverage = resolve(CoverageBoard::class)->forRounds([$roundId])[$roundId];

    expect($coverage->writers)->toBe(['Amy', 'Zed'])
        ->and($coverage->photojournalists)->toBe(['Pia'])
        ->and($coverage->isCovered())->toBeTrue()
        ->and($coverage->status)->toBe(EditorialStatus::Posted)
        ->and($coverage->postUrl)->toBe('https://example.test/post/1');
});

it('reads any number of rounds with the same number of queries', function (): void {
    $editionId = CoverageWorld::edition();
    $roundIds = [CoverageWorld::round($editionId)];
    $few = QueryCounter::during(fn () => resolve(CoverageBoard::class)->forRounds($roundIds));

    foreach (range(1, 6) as $ignored) {
        $roundIds[] = CoverageWorld::round($editionId);
    }

    $many = QueryCounter::during(fn () => resolve(CoverageBoard::class)->forRounds($roundIds));

    expect($many)->toBe($few);
});

it('drops the coverage and editorial status of a round when the round is deleted, so a bracket can be regenerated', function (): void {
    $editionId = CoverageWorld::edition();
    $roundId = CoverageWorld::round($editionId);
    $staff = PublicationStaffFactory::new()->forEdition($editionId)->writer()->createOne();
    CoverageAssignmentFactory::new()->forRound($roundId)->forStaff($staff->id)->createOne();
    RoundEditorialStatusFactory::new()->forRound($roundId)->posted()->createOne();

    DB::table('rounds')->where('id', $roundId)->delete();

    expect(DB::table('coverage_assignments')->count())->toBe(0)
        ->and(DB::table('round_editorial_statuses')->count())->toBe(0)
        ->and(DB::table('publication_staff')->count())->toBe(1);
});
