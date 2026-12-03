<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\Actions\RevealStandingsAction;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\PublicRanking\Exceptions\CurtainNotAllowedException;
use App\Features\PublicRanking\Exceptions\ForbiddenException;
use App\Features\PublicRanking\Exceptions\InvalidCurtainException;
use App\Features\PublicRanking\Exceptions\SnapshotWriteException;
use App\Features\PublicRanking\Models\StandingsCurtain;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Features\PublicRanking\Tests\Support\FailingAuditRecorder;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PayloadKeys;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Tests\Support\Thrown;

use function Pest\Laravel\get;

beforeEach(function (): void {
    SnapshotPath::fresh();
});

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function curtainOf(CurtainMode $mode = CurtainMode::Curtain, string $headline = 'Results at the closing programme', ?string $message = 'Covered Court 1', ?CarbonImmutable $revealAt = null): CurtainData
{
    return new CurtainData($mode, $headline, $message, $revealAt);
}

function hide(ActorData $actor, CurtainData $curtain): bool
{
    return resolve(HideStandingsAction::class)->execute($actor, $curtain);
}

function reveal(ActorData $actor): bool
{
    return resolve(RevealStandingsAction::class)->execute($actor);
}

it('hides the public standings behind a curtain as a new snapshot version without releasing anything', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Event::fake([ReleaseCompleted::class]);

    $changed = hide(Releases::staff('organizer'), curtainOf(revealAt: FixtureStandings::at('2026-12-14 09:00:00')));
    $payload = Releases::latestPayload();

    expect($changed)->toBeTrue()
        ->and($payload['version'])->toBe(2)
        ->and($payload['standings'])->toBe([])
        ->and($payload['history'])->toBe([])
        ->and($payload['notes'])->toBe([])
        ->and($payload['recent'])->toHaveCount(1)
        ->and($payload['curtain'])->toEqual([
            'mode' => 'curtain',
            'headline' => 'Results at the closing programme',
            'message' => 'Covered Court 1',
            'reveal_at' => '2026-12-14T17:00:00+08:00',
        ])
        ->and(PayloadKeys::violations($payload))->toBe([])
        ->and(Releases::fileDocument($path))->toEqual($payload);
    Event::assertNotDispatched(ReleaseCompleted::class);

    $hidden = AuditRows::all('standings.hidden');

    expect($hidden)->toHaveCount(1)
        ->and($hidden[0])->toMatchArray([
            'actor_type' => 'user',
            'subject_type' => 'standings_curtain',
            'edition_id' => $world->editionId,
            'before' => null,
            'after' => [
                'mode' => 'curtain',
                'headline' => 'Results at the closing programme',
                'message' => 'Covered Court 1',
                'reveal_at' => '2026-12-14T09:00:00+00:00',
                'version' => 2,
            ],
        ])
        ->and(AuditRows::all('release.run')[1]['reason'] ?? null)->toBe('standings_hidden');
});

it('keeps ranks and points but hides every team in anonymous mode', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);

    hide(Releases::staff('organizer'), curtainOf(CurtainMode::Anonymous));
    $payload = Releases::latestPayload();
    $standings = is_array($payload['standings']) ? $payload['standings'] : [];

    expect($standings)->toHaveCount(5)
        ->and(array_column($standings, 'rank'))->toBe([1, 2, 3, 4, 5])
        ->and(array_map(fn (mixed $line): mixed => is_array($line) ? $line['team'] : 'missing', $standings))->toBe([null, null, null, null, null])
        ->and(data_get($payload, 'curtain.mode'))->toBe('anonymous');
});

it('stores nothing new when the curtain is saved again with the same values', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    $organizer = Releases::staff('organizer');
    hide($organizer, curtainOf());

    expect(hide($organizer, curtainOf()))->toBeFalse()
        ->and(Releases::snapshotCount())->toBe(2)
        ->and(AuditRows::all('standings.hidden'))->toHaveCount(1)
        ->and(AuditRows::all('standings.curtain_updated'))->toBe([]);
});

it('stores a new version and records the old and new values when the curtain is edited', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    $organizer = Releases::staff('organizer');
    hide($organizer, curtainOf());

    hide($organizer, curtainOf(CurtainMode::Anonymous, 'Who leads?', null));
    $updated = AuditRows::all('standings.curtain_updated');

    expect(Releases::latestPayload()['version'])->toBe(3)
        ->and(StandingsCurtain::query()->count())->toBe(1)
        ->and($updated)->toHaveCount(1)
        ->and(data_get($updated[0], 'before.mode'))->toBe('curtain')
        ->and(data_get($updated[0], 'after.mode'))->toBe('anonymous')
        ->and(data_get($updated[0], 'after.message'))->toBeNull();
});

it('keeps a release masked while the standings are hidden', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    hide(Releases::staff('organizer'), curtainOf());
    $world->approve($world->event('Chess'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:30:00'));

    Releases::run();
    $payload = Releases::latestPayload();

    expect($payload['version'])->toBe(3)
        ->and($payload['standings'])->toBe([])
        ->and($payload['recent'])->toHaveCount(2)
        ->and(data_get($payload, 'curtain.mode'))->toBe('curtain');
});

it('keeps the final snapshot of a closed edition behind the curtain until the reveal', function (): void {
    SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Releases::close($world->editionId);
    Releases::run();
    $clock->advanceSeconds(60);

    hide(Releases::staff('organizer'), curtainOf());
    $hidden = Releases::latestPayload();
    reveal(Releases::staff('organizer'));
    $revealed = Releases::latestPayload();

    expect($hidden['final'])->toBeTrue()
        ->and($hidden['standings'])->toBe([])
        ->and($revealed['final'])->toBeTrue()
        ->and($revealed['standings'])->toHaveCount(5)
        ->and($revealed)->not->toHaveKey('curtain');
});

it('applies a curtain saved before the first release to that release', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();

    expect(hide(Releases::staff('organizer'), curtainOf()))->toBeTrue()
        ->and(Releases::snapshotCount())->toBe(0);

    Releases::afterReleasing($world);

    expect(Releases::latestPayload()['standings'])->toBe([])
        ->and(data_get(Releases::latestPayload(), 'curtain.headline'))->toBe('Results at the closing programme');
});

it('reveals the full standings at once when the organizer reveals now', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $shown = Releases::latestPayload();
    $organizer = Releases::staff('organizer');
    hide($organizer, curtainOf());

    expect(reveal($organizer))->toBeTrue();

    $payload = Releases::latestPayload();
    $revealed = AuditRows::all('standings.revealed');

    expect($payload['version'])->toBe(3)
        ->and($payload)->not->toHaveKey('curtain')
        ->and($payload['standings'])->toEqual($shown['standings'])
        ->and(Releases::fileDocument($path))->toEqual($payload)
        ->and(StandingsCurtain::query()->count())->toBe(0)
        ->and($revealed)->toHaveCount(1)
        ->and($revealed[0]['actor_type'])->toBe('user')
        ->and($revealed[0]['reason'])->toBeNull()
        ->and(data_get($revealed[0], 'before.headline'))->toBe('Results at the closing programme')
        ->and(data_get($revealed[0], 'after.version'))->toBe(3);
});

it('refuses to reveal standings that are already shown', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    Thrown::by(static fn (): bool => reveal(Releases::staff('organizer')), CurtainNotAllowedException::class);

    expect(Releases::snapshotCount())->toBe(1);
});

it('lets the system reveal only once the scheduled reveal time has passed', function (): void {
    SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    hide(Releases::staff('organizer'), curtainOf(revealAt: FixtureStandings::at('2026-12-14 09:00:00')));

    expect(reveal(ActorData::system()))->toBeFalse()
        ->and(StandingsCurtain::query()->count())->toBe(1);

    $clock->advanceSeconds(3600);

    expect(reveal(ActorData::system()))->toBeTrue()
        ->and(Releases::latestPayload())->not->toHaveKey('curtain')
        ->and(AuditRows::all('standings.revealed')[0])->toMatchArray(['actor_type' => 'system', 'reason' => 'scheduled reveal']);
});

it('never lets the system reveal a curtain without a reveal time', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    hide(Releases::staff('organizer'), curtainOf());

    expect(reveal(ActorData::system()))->toBeFalse()
        ->and(Releases::latestPayload()['standings'])->toBe([]);
});

it('refuses everyone but the organizer and the system on a hide and audits the refusal', function (string $who): void {
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    Thrown::by(static fn (): bool => hide(Releases::staff($who), curtainOf()), ForbiddenException::class);

    expect(StandingsCurtain::query()->count())->toBe(0)
        ->and(Releases::snapshotCount())->toBe(1)
        ->and(AuditRows::all('auth.denied')[0] ?? null)->toMatchArray(['subject_type' => 'standings_curtain', 'reason' => 'publicranking.curtain']);
})->with(['tabulator', 'publication', 'admin', 'volunteer']);

it('refuses everyone but the organizer and the system on a reveal and audits the refusal', function (string $who): void {
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    hide(Releases::staff('organizer'), curtainOf());

    Thrown::by(static fn (): bool => reveal(Releases::staff($who)), ForbiddenException::class);

    expect(StandingsCurtain::query()->count())->toBe(1)
        ->and(AuditRows::all('auth.denied')[0] ?? null)->toMatchArray(['subject_type' => 'standings_curtain', 'reason' => 'publicranking.reveal']);
})->with(['tabulator', 'publication', 'admin', 'volunteer']);

it('refuses a curtain with an invalid headline, message or reveal time and stores nothing', function (CurtainData $curtain, string $field): void {
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    $refusal = Thrown::by(static fn (): bool => hide(Releases::staff('organizer'), $curtain), InvalidCurtainException::class);

    expect($refusal->problemExtensions())->toBe(['field' => $field])
        ->and(StandingsCurtain::query()->count())->toBe(0)
        ->and(Releases::snapshotCount())->toBe(1);
})->with([
    'a headline under 3 characters' => [fn (): CurtainData => curtainOf(headline: 'Go'), 'headline'],
    'a headline over 80 characters' => [fn (): CurtainData => curtainOf(headline: str_repeat('a', 81)), 'headline'],
    'a headline on two lines' => [fn (): CurtainData => curtainOf(headline: "Results\nsoon"), 'headline'],
    'an untrimmed headline' => [fn (): CurtainData => curtainOf(headline: ' Results soon'), 'headline'],
    'a message over 500 characters' => [fn (): CurtainData => curtainOf(message: str_repeat('a', 501)), 'message'],
    'a message with a control character' => [fn (): CurtainData => curtainOf(message: "Court\u{0007}1"), 'message'],
    'a reveal time in the past' => [fn (): CurtainData => curtainOf(revealAt: FixtureStandings::at('2026-12-14 07:59:00')), 'reveal_at'],
    'a reveal time right now' => [fn (): CurtainData => curtainOf(revealAt: FixtureStandings::at('2026-12-14 08:00:00')), 'reveal_at'],
]);

it('accepts a 500 character message with line breaks and an 80 character headline', function (): void {
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    expect(hide(Releases::staff('organizer'), curtainOf(headline: str_repeat('a', 80), message: str_repeat("ab\n", 166).'ab')))->toBeTrue();
});

it('refuses a curtain when only a rehearsal edition exists', function (): void {
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::activeRehearsal();

    Thrown::by(static fn (): bool => hide(Releases::staff('organizer'), curtainOf()), CurtainNotAllowedException::class);

    expect(StandingsCurtain::query()->count())->toBe(0);
});

it('rolls back the curtain and its snapshot version when the audit row cannot be written', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    $before = file_get_contents($path);
    $organizer = Releases::staff('organizer');
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    Thrown::by(static fn (): bool => hide($organizer, curtainOf()), RuntimeException::class);

    expect(StandingsCurtain::query()->count())->toBe(0)
        ->and(Releases::snapshotCount())->toBe(1)
        ->and(file_get_contents($path))->toBe($before);
});

it('withdraws the old file when the masked file cannot be written, so the board falls back to the masked row', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    $organizer = Releases::staff('organizer');
    Releases::failingFile();
    Exceptions::fake();

    hide($organizer, curtainOf());

    Exceptions::assertReported(SnapshotWriteException::class);
    expect(file_exists($path))->toBeFalse()
        ->and(Releases::decode(get(route('board.standings'))->getContent())['standings'])->toBe([]);
});
