<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\Actions\RevealStandingsAction;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PayloadKeys;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\withoutVite;

beforeEach(function (): void {
    withoutVite();
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
});

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function hideOverHttp(CurtainMode $mode): void
{
    resolve(HideStandingsAction::class)->execute(Releases::staff('tabulator'), new CurtainData($mode, 'Results at the closing programme', '<b>Covered Court 1</b>'));
}

/**
 * @return list<string>
 */
function teamIdentities(): array
{
    return ['"BC"', '"CEAT"', 'Red Lions', 'Business College', '#C8102E'];
}

it('serves the same masked document on the board file, the api and the page', function (CurtainMode $mode): void {
    hideOverHttp($mode);

    $board = get(route('board.standings'));
    $api = getJson(route('api.public.standings'));
    $standings = json_encode(Releases::decode($board->getContent())['standings'], JSON_THROW_ON_ERROR);

    $board->assertOk()->assertHeaderMissing('Set-Cookie');
    $api->assertOk()->assertHeaderMissing('Set-Cookie');

    expect(Releases::decode($board->getContent()))->toEqual(Releases::latestPayload())
        ->and(Releases::decode($api->getContent()))->toEqual(Releases::latestPayload())
        ->and(PayloadKeys::violations(Releases::latestPayload()))->toBe([]);

    foreach (teamIdentities() as $identity) {
        expect($standings)->not->toContain($identity);
    }

    get(route('home'))
        ->assertOk()
        ->assertHeaderMissing('Set-Cookie')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Ranking')
            ->where('snapshot.curtain.mode', $mode->value)
            ->where('snapshot.curtain.headline', 'Results at the closing programme')
            ->where('snapshot.curtain.message', '<b>Covered Court 1</b>')
            ->has('snapshot.history', 0)
            ->has('snapshot.notes', 0)
            ->has('snapshot.recent', 1));
})->with([CurtainMode::Curtain, CurtainMode::Anonymous]);

it('changes the entity tag on every hide and reveal so open pages pick the change up', function (): void {
    $shown = get(route('board.standings'))->headers->get('ETag');

    hideOverHttp(CurtainMode::Curtain);
    $hidden = get(route('board.standings'))->headers->get('ETag');

    resolve(RevealStandingsAction::class)->execute(Releases::staff('tabulator'));
    $revealed = get(route('board.standings'));

    expect($hidden)->toMatch('/^"v2-/')
        ->and($revealed->headers->get('ETag'))->toMatch('/^"v3-/')
        ->and([$shown, $hidden, $revealed->headers->get('ETag')])->toHaveCount(3)
        ->and(array_unique([$shown, $hidden, $revealed->headers->get('ETag')]))->toHaveCount(3)
        ->and(Releases::decode($revealed->getContent()))->not->toHaveKey('curtain');
});

it('keeps the shown document free of any curtain key', function (): void {
    expect(Releases::decode(get(route('board.standings'))->getContent()))->not->toHaveKey('curtain')
        ->and(array_keys(Releases::latestPayload()))->toEqualCanonicalizing(['schema_version', 'edition', 'generated_at', 'version', 'final', 'standings', 'recent', 'history', 'notes']);
});
