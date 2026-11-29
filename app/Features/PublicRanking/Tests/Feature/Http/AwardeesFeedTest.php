<?php

declare(strict_types=1);

use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PayloadKeys;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Standings\Enums\DeliberationStatus;
use Database\Factories\AwardFactory;
use Database\Factories\AwardWinnerFactory;
use Database\Factories\DeliberationFactory;
use Database\Factories\EventFactory;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function feedWithAwardee(DeliberationStatus $status): void
{
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $deliberation = DeliberationFactory::new()->createOne(['edition_id' => $world->editionId, 'status' => $status]);
    $award = AwardFactory::new()->forEvent(EventFactory::new()->forEdition($world->editionId)->createOne(['name' => 'Debate']))->titled('Best Debater')->tenths(750)->createOne();
    AwardWinnerFactory::new()->forAward($award, $deliberation, $world->teamId('SHS'))->createOne(['winner_names' => ['Juan Dela Cruz'], 'awarded_on' => '2026-12-14']);

    Releases::afterReleasing($world);
}

it('carries the finalized awardees in both standings feeds', function (): void {
    feedWithAwardee(DeliberationStatus::Finalized);

    $board = Releases::decode(get(route('board.standings'))->getContent());
    $api = Releases::decode(getJson(route('api.public.standings'))->getContent());
    $line = ['award' => 'Best Debater', 'event' => 'Debate', 'code' => 'SHS', 'name' => 'Juan Dela Cruz', 'points' => 75, 'awarded_on' => '2026-12-14'];

    expect($board['awards'] ?? null)->toEqual([$line])
        ->and($api['awards'] ?? null)->toEqual([$line])
        ->and($board['schema_version'] ?? null)->toBe(2)
        ->and(PayloadKeys::violations($board))->toBe([]);
});

it('publishes no awardee while the final deliberation is still in progress', function (): void {
    feedWithAwardee(DeliberationStatus::InDeliberation);

    $board = Releases::decode(get(route('board.standings'))->getContent());

    expect($board)->not->toHaveKey('awards')
        ->and(json_encode($board))->not->toContain('Juan Dela Cruz');
});
