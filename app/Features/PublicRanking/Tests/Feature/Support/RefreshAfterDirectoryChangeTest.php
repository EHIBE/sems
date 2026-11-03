<?php

declare(strict_types=1);

use App\Features\Directory\Actions\SaveCategoryAction;
use App\Features\Directory\Actions\SaveDepartmentAction;
use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\DTOs\SaveCategoryData;
use App\Features\Directory\DTOs\SaveDepartmentData;
use App\Features\PublicRanking\Support\RefreshAfterDirectoryChange;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Shared\Authorization\ActorData;
use Database\Factories\EditionFactory;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function healthSciencesInBlue(PublicRankingWorld $world): void
{
    resolve(SaveDepartmentAction::class)->execute(Releases::staff('ssg_officer'), new SaveDepartmentData(
        id: $world->departmentId('CHS'),
        code: 'CHS',
        name: 'College of Health Sciences',
        teamName: 'White Wolves',
        colorFill: '#1D4ED8',
        colorText: '#FFFFFF',
        colorOutline: null,
    ));
}

function computedStandings(PublicRankingWorld $world): void
{
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
}

function healthSciencesRow(int $editionId, StandingView $view): ?StandingRowData
{
    $standings = resolve(StandingsQuery::class)->latest($editionId, $view);

    return array_find($standings->rows ?? [], static fn (StandingRowData $row): bool => $row->departmentCode === 'CHS');
}

it('is the follow-up the application runs after a directory change', function (): void {
    expect(resolve(DirectoryChangeFollowUp::class))->toBeInstanceOf(RefreshAfterDirectoryChange::class);
});

it('recomputes the official and projected standings with the saved department colours', function (StandingView $view): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-15 08:00:00'));
    computedStandings($world);

    healthSciencesInBlue($world);

    $row = healthSciencesRow($world->editionId, $view);

    expect($row?->colorFill)->toBe('#1D4ED8')
        ->and($row?->colorText)->toBe('#FFFFFF')
        ->and($row?->colorOutline)->toBeNull()
        ->and($row?->rank)->toBe(5)
        ->and($row?->totalPointsTenths)->toBe(20);
})->with([
    'official' => StandingView::Official,
    'projected' => StandingView::Projected,
]);

it('recomputes a rehearsal edition and a draft edition that already have standings', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeRehearsal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-15 08:00:00'));
    computedStandings($world);
    $draft = $world->alongside(EditionFactory::new()->real()->draft()->createOne()->id);
    $draft->approve($draft->event('Chess'), ['CHS', 'BC', 'CEAT', 'CEAS', 'SHS'], FixtureStandings::at('2026-12-15 08:00:00'));
    computedStandings($draft);

    healthSciencesInBlue($world);

    expect(healthSciencesRow($world->editionId, StandingView::Official)?->colorFill)->toBe('#1D4ED8')
        ->and(healthSciencesRow($draft->editionId, StandingView::Official)?->colorFill)->toBe('#1D4ED8');
});

it('leaves a closed edition and an edition without standings untouched', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::closedReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-13 08:00:00'));
    computedStandings($world);
    $empty = $world->alongside(EditionFactory::new()->real()->draft()->createOne()->id);
    $empty->event('Chess');

    $before = StandingSnapshot::query()->count();

    healthSciencesInBlue($world);

    expect(StandingSnapshot::query()->count())->toBe($before)
        ->and(StandingSnapshot::query()->where('edition_id', $empty->editionId)->exists())->toBeFalse()
        ->and(healthSciencesRow($world->editionId, StandingView::Official)?->colorFill)->toBe('#FFFFFF');
});

it('recomputes the standings when a category is renamed', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-15 08:00:00'));
    computedStandings($world);

    resolve(SaveCategoryAction::class)->execute(Releases::staff('ssg_officer'), new SaveCategoryData(
        id: $world->categoryId(),
        slug: 'athletics',
        name: 'Athletics',
        colorToken: 'green',
        sort: 1,
    ));

    $standings = resolve(StandingsQuery::class)->latest($world->editionId, StandingView::Official);

    expect(array_map(static fn ($event): string => $event->categoryName, $standings->events ?? []))->toBe(['Athletics']);
});
