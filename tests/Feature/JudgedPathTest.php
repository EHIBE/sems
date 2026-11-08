<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Department;
use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Judging\Actions\AssignJudgeAction;
use App\Features\Judging\Actions\SaveJudgingSetupAction;
use App\Features\Judging\DTOs\AssignJudgeData;
use App\Features\Judging\DTOs\CriterionInputData;
use App\Features\Judging\DTOs\SaveJudgingSetupData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\OpenResultData;
use Database\Factories\EditionFactory;
use Database\Factories\PointsTableRowFactory;
use Database\Factories\RoundFactory;
use Database\Factories\TieBreakRuleFactory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\AuthManager;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use LogicException;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;
use function Pest\Laravel\withToken;

function judgedText(mixed $value): string
{
    return is_string($value) ? $value : throw new LogicException('Expected a string.');
}

/**
 * @param  TestResponse<Response>  $response
 * @return list<int>
 */
function judgedIds(TestResponse $response, string $key): array
{
    $items = $response->json($key);
    $ids = [];

    foreach (is_array($items) ? $items : [] as $item) {
        $id = is_array($item) ? ($item['id'] ?? null) : null;
        $ids[] = is_int($id) ? $id : throw new LogicException('Expected an id.');
    }

    return $ids;
}

/**
 * @return array{event: int, round: int, pin: string, handle: string, tabulator: User, editionId: int}
 */
function judgedWorld(): array
{
    seed(DatabaseSeeder::class);

    $edition = EditionFactory::new()->real()->active()->createOne();
    TieBreakRuleFactory::new()->createOne(['edition_id' => $edition->id, 'position' => 1]);

    $organizerUser = User::factory()->organizer()->createOne();
    $organizer = $organizerUser->toActorData();

    $event = resolve(SaveEventAction::class)->execute($organizer, new SaveEventData(
        null,
        $edition->id,
        Category::query()->where('slug', 'hiyas')->firstOrFail()->id,
        'Hiyas ng NDDU',
        ScoringFormat::Rubric,
        true,
        true,
        TiePolicy::Average,
        ForfeitPolicy::CloseGap,
        RoundRule::None,
        null,
    ));

    foreach (range(1, Department::query()->count()) as $rank) {
        PointsTableRowFactory::new()->forEvent($event->id)->ranked($rank, number_format(12 - $rank * 2, 1, '.', ''))->createOne();
    }

    $round = RoundFactory::new()->createOne(['event_id' => $event->id, 'name' => 'Final round', 'sequence' => 1, 'kind' => RoundKind::Judged]);

    resolve(SaveJudgingSetupAction::class)->execute($organizer, new SaveJudgingSetupData(
        $event->id,
        JudgeMethod::Average,
        new ScaleData(0, 10000, 500),
        [
            new CriterionInputData(null, 'Poise', 3000),
            new CriterionInputData(null, 'Talent', 4000),
            new CriterionInputData(null, 'Delivery', 3000),
        ],
    ));

    $issued = resolve(AssignJudgeAction::class)->execute($organizer, new AssignJudgeData($event->id, 'HYS-J01', 'Judge One', null));

    return [
        'event' => $event->id,
        'round' => $round->id,
        'pin' => $issued->pin,
        'handle' => $issued->handle,
        'tabulator' => User::factory()->tabulator()->createOne(),
        'editionId' => $edition->id,
    ];
}

it('takes a judged event from PIN login through blind scoring and lock to a COA decision', function (): void {
    $world = judgedWorld();

    $login = postJson('/api/v1/auth/judge/login', ['handle' => $world['handle'], 'pin' => $world['pin']])->assertOk();
    $token = judgedText($login->json('token'));

    expect($login->json('abilities'))->toBe(['judge:event:'.$world['event']]);

    resolve(AuthManager::class)->forgetGuards();
    $assignments = withToken($token)->getJson('/api/v1/judge/assignments')->assertOk();

    expect($assignments->json('event.id'))->toBe($world['event']);
    expect($assignments->json('rounds.0.id'))->toBe($world['round']);

    resolve(AuthManager::class)->forgetGuards();
    $round = withToken($token)->getJson('/api/v1/judge/rounds/'.$world['round'])->assertOk();

    $entryOrder = judgedIds($round, 'entries');
    $criteria = judgedIds($round, 'criteria');

    expect($entryOrder)->toHaveCount(5);
    expect($criteria)->toHaveCount(3);

    $scores = [];

    foreach ($entryOrder as $index => $entryId) {
        foreach ($criteria as $criterionId) {
            $scores[] = ['event_entry_id' => $entryId, 'criterion_id' => $criterionId, 'value' => 9.5 - $index];
        }
    }

    resolve(AuthManager::class)->forgetGuards();
    withToken($token)->putJson('/api/v1/judge/rounds/'.$world['round'].'/scores', ['revision' => 1, 'scores' => $scores])->assertOk();

    expect(DB::table('result_versions')->count())->toBe(0);

    resolve(AuthManager::class)->forgetGuards();
    withToken($token)->postJson('/api/v1/judge/rounds/'.$world['round'].'/lock')->assertOk()->assertJsonPath('locked', true);

    $version = DB::table('result_versions')->where('event_id', $world['event'])->first();

    expect($version)->not->toBeNull();
    expect($version?->state)->toBe('submitted');
    expect($version?->round_id)->toBeNull();
    expect($version?->created_by)->toBeNull();

    $versionId = is_int($version?->id) ? $version->id : 0;
    $ranks = array_values(array_map(
        fn (mixed $id): int => is_int($id) ? $id : 0,
        DB::table('result_entries')->where('result_version_id', $versionId)->orderBy('rank')->pluck('event_entry_id')->all(),
    ));

    expect($ranks)->toBe($entryOrder);
    expect(DB::table('tabulations')->count())->toBe(1);

    $tabulator = $world['tabulator']->toActorData();
    resolve(OpenResultAction::class)->execute($tabulator, new OpenResultData($versionId, 1));
    resolve(ApproveResultAction::class)->execute($tabulator, new ApproveResultData($versionId, 1));

    expect(DB::table('result_versions')->where('id', $versionId)->value('state'))->toBe('approved');
    expect(DB::table('events')->where('id', $world['event'])->value('official_version_id'))->toBe($versionId);
});

it('keeps a judge token away from the volunteer and review surfaces and from other judges', function (): void {
    $world = judgedWorld();

    getJson('/api/v1/judge/assignments')->assertUnauthorized();

    $token = judgedText(postJson('/api/v1/auth/judge/login', ['handle' => $world['handle'], 'pin' => $world['pin']])->json('token'));

    resolve(AuthManager::class)->forgetGuards();
    withToken($token)->getJson('/api/v1/volunteer/assignments')->assertForbidden();

    resolve(AuthManager::class)->forgetGuards();
    withToken($token)->postJson('/api/v1/me/password', [])->assertForbidden();

    resolve(AuthManager::class)->forgetGuards();
    withToken($token)->getJson('/api/v1/judge/rounds/999999')->assertNotFound();

});

it('answers a wrong PIN and an unknown handle with the same 401 and never reveals which one it was', function (): void {
    $world = judgedWorld();

    $wrongPin = postJson('/api/v1/auth/judge/login', ['handle' => $world['handle'], 'pin' => '000000']);
    $unknown = postJson('/api/v1/auth/judge/login', ['handle' => 'NOBODY-1', 'pin' => '000000']);

    $wrongPin->assertUnauthorized();
    $unknown->assertUnauthorized();

    expect($wrongPin->json('detail'))->toBe($unknown->json('detail'));
});

it('stores no clear-text PIN anywhere after the judge is assigned', function (): void {
    $world = judgedWorld();

    foreach (['judge_assignments', 'judges', 'audit_log', 'personal_access_tokens'] as $table) {
        $dump = json_encode(DB::table($table)->get()->all());

        expect(str_contains((string) $dump, $world['pin']))->toBeFalse();
    }
});

it('refuses scores outside the scale and writes nothing', function (): void {
    $world = judgedWorld();
    $token = judgedText(postJson('/api/v1/auth/judge/login', ['handle' => $world['handle'], 'pin' => $world['pin']])->json('token'));

    resolve(AuthManager::class)->forgetGuards();
    $round = withToken($token)->getJson('/api/v1/judge/rounds/'.$world['round'])->assertOk();
    $entry = $round->json('entries.0.id');
    $criterion = $round->json('criteria.0.id');

    resolve(AuthManager::class)->forgetGuards();
    withToken($token)
        ->putJson('/api/v1/judge/rounds/'.$world['round'].'/scores', ['revision' => 1, 'scores' => [['event_entry_id' => $entry, 'criterion_id' => $criterion, 'value' => 10.5]]])
        ->assertStatus(422);

    expect(DB::table('judge_scores')->count())->toBe(0);
});
