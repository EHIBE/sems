<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Team;
use App\Features\Editions\Models\Edition;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\Enums\StandingView;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\Actions\PublishResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\OpenResultData;
use App\Features\Verification\DTOs\PublishResultData;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\PointsTableRowFactory;
use Database\Factories\TieBreakRuleFactory;
use Database\Factories\VolunteerAssignmentFactory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\AuthManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\artisan;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;
use function Pest\Laravel\withToken;

function endToEndRelease(): void
{
    $command = artisan('sems:release-due');
    assert($command instanceof PendingCommand);
    $command->assertSuccessful();
}

function endToEndText(mixed $value): string
{
    return is_string($value) ? $value : throw new LogicException('Expected a string.');
}

function endToEndNumber(mixed $value): int
{
    return is_int($value) ? $value : throw new LogicException('Expected an integer.');
}

/**
 * @return array{edition: Edition, event: int, entries: array<string, int>, volunteer: User, tabulator: User}
 */
function endToEndWorld(): array
{
    seed(DatabaseSeeder::class);

    $edition = EditionFactory::new()->real()->active()->withReleaseDelay(120)->createOne();
    TieBreakRuleFactory::new()->createOne(['edition_id' => $edition->id, 'position' => 1]);

    $category = Category::query()->where('slug', 'sports')->firstOrFail();
    $event = EventFactory::new()->forEdition($edition->id)->inCategory($category->id)->createOne(['name' => 'Basketball']);

    $entries = [];
    $points = ['10.0', '8.0', '6.0', '4.0', '2.0'];

    foreach (Team::query()->orderBy('code')->get() as $index => $team) {
        $entries[$team->code] = EventEntryFactory::new()->forEvent($event->id)->forTeam($team->id)->createOne()->id;
        PointsTableRowFactory::new()->forEvent($event->id)->ranked($index + 1, $points[$index])->createOne();
    }

    $volunteer = User::factory()->volunteer()->createOne(['username' => 'vic', 'name' => 'Victor Volunteer']);
    VolunteerAssignmentFactory::new()->forEvent($event->id)->forVolunteer($volunteer->id)->primary()->createOne();

    $tabulator = User::factory()->tabulator()->createOne();

    return ['edition' => $edition, 'event' => $event->id, 'entries' => $entries, 'volunteer' => $volunteer, 'tabulator' => $tabulator];
}

/**
 * @param  array<string, int>  $entries
 * @param  list<string>  $order
 * @return array<string, mixed>
 */
function endToEndResult(array $entries, array $order, string $clientUuid): array
{
    $payload = [];

    foreach ($order as $index => $code) {
        $payload[] = ['event_entry_id' => $entries[$code], 'status' => 'competing', 'rank' => $index + 1, 'raw_score' => 90 - $index * 5];
    }

    return [
        'client_uuid' => $clientUuid,
        'round_id' => null,
        'client_created_at' => '2026-12-14T14:02:11+08:00',
        'entries' => $payload,
        'remarks' => 'Match ended on time',
        'photos_expected' => 0,
    ];
}

beforeEach(function (): void {
    $directory = storage_path('framework/testing/board');
    File::deleteDirectory($directory);
    config(['sems.public_snapshot.path' => $directory.'/standings.json']);
});

afterEach(function (): void {
    Carbon::setTestNow();
    File::deleteDirectory(storage_path('framework/testing/board'));
});

it('takes a result from the volunteer phone to the public page only after COA approval and the release delay', function (): void {
    $world = endToEndWorld();
    $submittedAt = CarbonImmutable::parse('2026-12-14 14:05:00', 'Asia/Manila');
    Carbon::setTestNow($submittedAt);

    $login = postJson('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])->assertOk();
    $token = endToEndText($login->json('token'));

    $key = (string) Str::uuid();
    $body = endToEndResult($world['entries'], ['BC', 'CEAT', 'CEAS', 'CHS', 'SHS'], $key);
    $url = '/api/v1/volunteer/events/'.$world['event'].'/results';

    resolve(AuthManager::class)->forgetGuards();
    $created = withToken($token)->withHeaders(['Idempotency-Key' => $key])->postJson($url, $body);
    $created->assertCreated()->assertJsonPath('state', 'submitted')->assertJsonPath('version_number', 1);
    $versionId = endToEndNumber($created->json('id'));

    resolve(AuthManager::class)->forgetGuards();
    $replayed = withToken($token)->withHeaders(['Idempotency-Key' => $key])->postJson($url, $body);
    $replayed->assertOk()->assertHeader('Idempotency-Replayed', 'true')->assertJsonPath('id', $versionId);

    expect(DB::table('result_versions')->count())->toBe(1);
    expect(DB::table('result_entries')->count())->toBe(5);
    expect(DB::table('audit_log')->where('action', 'result.submitted')->count())->toBe(1);

    getJson('/api/v1/public/standings')->assertNotFound();
    get('/board/standings.json')->assertNotFound();

    $tabulator = $world['tabulator']->toActorData();
    resolve(OpenResultAction::class)->execute($tabulator, new OpenResultData($versionId, 1));
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($versionId, 1));

    $version = DB::table('result_versions')->where('id', $versionId)->first();

    expect($version)->not->toBeNull();
    expect($version?->state)->toBe('approved');

    $releaseAt = CarbonImmutable::parse(endToEndText($version?->release_at), 'UTC');

    expect($releaseAt->equalTo($submittedAt->addMinutes(120)))->toBeTrue();
    expect(DB::table('events')->where('id', $world['event'])->value('official_version_id'))->toBe($versionId);

    $official = resolve(StandingsQuery::class)->latest($world['edition']->id, StandingView::Official);

    expect($official)->not->toBeNull();
    expect($official?->rows[0]->teamCode)->toBe('BC');
    expect($official?->rows[0]->totalPointsTenths)->toBe(100);
    expect($official?->rows[0]->gold)->toBe(1);

    endToEndRelease();
    get('/board/standings.json')->assertNotFound();
    expect(DB::table('published_snapshots')->count())->toBe(0);

    Carbon::setTestNow($releaseAt->subSecond());
    endToEndRelease();
    expect(DB::table('published_snapshots')->count())->toBe(0);
    expect(DB::table('result_versions')->where('id', $versionId)->value('published_at'))->toBeNull();

    Carbon::setTestNow($releaseAt);
    endToEndRelease();

    expect(DB::table('published_snapshots')->count())->toBe(1);
    expect(DB::table('result_versions')->where('id', $versionId)->value('published_at'))->not->toBeNull();

    $board = get('/board/standings.json')->assertOk()->assertHeader('ETag');
    expect($board->json('standings.0.team.code'))->toBe('BC');
    expect($board->json('standings.0.points'))->toEqual(10.0);
    expect($board->json('recent.0.event'))->toBe('Basketball');
    expect($board->json('recent.0.ranks.0'))->toBe(['rank' => 1, 'code' => 'BC']);

    $encoded = $board->getContent();

    expect($encoded)->not->toContain('Victor');
    expect($encoded)->not->toContain('vic');
    expect($encoded)->not->toContain('Match ended on time');
    expect($encoded)->not->toContain('raw_score');
    expect($encoded)->not->toContain('period');

    $public = getJson('/api/v1/public/standings')->assertOk()->assertJsonPath('standings.0.team.code', 'BC');

    expect($public->getContent())->not->toContain('raw_score');
    expect($public->getContent())->not->toContain('period');

    get('/')->assertOk()
        ->assertHeaderMissing('Set-Cookie')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Ranking')
            ->where('snapshot.standings.0.team.code', 'BC')
            ->missing('auth'));

    endToEndRelease();
    expect(DB::table('published_snapshots')->count())->toBe(1);

    expect(DB::table('audit_log')->whereIn('action', ['result.submitted', 'result.opened', 'result.approved', 'release.run'])->count())->toBe(4);
});

it('keeps a result that nobody approved out of the public snapshot however long it waits', function (): void {
    $world = endToEndWorld();
    Carbon::setTestNow(CarbonImmutable::parse('2026-12-14 14:05:00', 'Asia/Manila'));

    $token = endToEndText(postJson('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])->json('token'));
    $key = (string) Str::uuid();

    resolve(AuthManager::class)->forgetGuards();
    withToken($token)->withHeaders(['Idempotency-Key' => $key])
        ->postJson('/api/v1/volunteer/events/'.$world['event'].'/results', endToEndResult($world['entries'], ['CEAT', 'BC', 'CEAS', 'CHS', 'SHS'], $key))
        ->assertCreated();

    Carbon::setTestNow(CarbonImmutable::parse('2026-12-20 09:00:00', 'Asia/Manila'));
    endToEndRelease();

    expect(DB::table('published_snapshots')->count())->toBe(0);
    get('/board/standings.json')->assertNotFound();
});

it('keeps a withheld result off every public surface until the tabulator publishes it', function (): void {
    $world = endToEndWorld();
    Carbon::setTestNow(CarbonImmutable::parse('2026-12-14 14:05:00', 'Asia/Manila'));

    $token = endToEndText(postJson('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])->json('token'));
    $key = (string) Str::uuid();

    resolve(AuthManager::class)->forgetGuards();
    $versionId = endToEndNumber(withToken($token)->withHeaders(['Idempotency-Key' => $key])
        ->postJson('/api/v1/volunteer/events/'.$world['event'].'/results', endToEndResult($world['entries'], ['BC', 'CEAT', 'CEAS', 'CHS', 'SHS'], $key))
        ->assertCreated()
        ->json('id'));

    $tabulator = $world['tabulator']->toActorData();
    resolve(OpenResultAction::class)->execute($tabulator, new OpenResultData($versionId, 1));
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($versionId, 1, publish: false));

    expect(resolve(StandingsQuery::class)->latest($world['edition']->id, StandingView::Official)?->rows[0]->teamCode)->toBe('BC');

    Carbon::setTestNow(CarbonImmutable::parse('2026-12-20 09:00:00', 'Asia/Manila'));
    endToEndRelease();

    expect(DB::table('published_snapshots')->count())->toBe(0);
    expect(DB::table('result_versions')->where('id', $versionId)->value('published_at'))->toBeNull();

    get('/board/standings.json')->assertNotFound();
    getJson('/api/v1/public/standings')->assertNotFound();

    resolve(PublishResultAction::class)->execute($tabulator, new PublishResultData($versionId, 1));
    endToEndRelease();

    expect(DB::table('published_snapshots')->count())->toBe(1);
    expect(DB::table('result_versions')->where('id', $versionId)->value('published_at'))->not->toBeNull();
    get('/board/standings.json')->assertOk()->assertJsonPath('standings.0.team.code', 'BC');
    getJson('/api/v1/public/standings')->assertOk()->assertJsonPath('standings.0.team.code', 'BC');
});
