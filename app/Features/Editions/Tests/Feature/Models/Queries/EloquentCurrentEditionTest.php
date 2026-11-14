<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\Queries\EloquentCurrentEdition;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    Route::middleware('web')->get('/probe/web/current-edition', fn (CurrentEdition $current): JsonResponse => response()->json(['id' => $current->resolve()?->id]));
    Route::middleware('api')->get('/probe/api/current-edition', fn (CurrentEdition $current): JsonResponse => response()->json(['id' => $current->resolve()?->id]));
});

function resolvedOnWeb(): ?int
{
    $id = getJson('/probe/web/current-edition')->json('id');

    return is_int($id) ? $id : null;
}

function resolvedOnApi(): ?int
{
    $id = getJson('/probe/api/current-edition')->json('id');

    return is_int($id) ? $id : null;
}

it('binds the current edition contract to the Eloquent implementation', function (): void {
    expect(app(CurrentEdition::class))->toBeInstanceOf(EloquentCurrentEdition::class);
});

it('returns the single active real edition when nothing is selected', function (Role $role): void {
    $active = Edition::factory()->real()->active()->createOne();
    Edition::factory()->real()->closed()->createOne();
    Edition::factory()->rehearsal()->active()->createOne();
    actingAs(Users::with($role));

    expect(resolvedOnWeb())->toBe($active->id);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('returns the edition an SSG officer or a JPG admin selected in the session', function (Role $role, EditionKind $kind): void {
    Edition::factory()->real()->active()->createOne();
    $selected = Edition::factory()->createOne(['kind' => $kind, 'status' => EditionStatus::Draft]);
    actingAs(Users::with($role));
    withSession(['sems.edition_id' => $selected->id]);

    expect(resolvedOnWeb())->toBe($selected->id);
})->with([
    'organizer rehearsal' => [Role::Organizer, EditionKind::Rehearsal],
    'organizer real' => [Role::Organizer, EditionKind::Real],
    'admin rehearsal' => [Role::Admin, EditionKind::Rehearsal],
    'admin real' => [Role::Admin, EditionKind::Real],
]);

it('ignores a selection stored in the session of any other role', function (Role $role): void {
    $active = Edition::factory()->real()->active()->createOne();
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    actingAs(Users::with($role));
    withSession(['sems.edition_id' => $rehearsal->id]);

    expect(resolvedOnWeb())->toBe($active->id);
})->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('ignores a selection when nobody is signed in', function (): void {
    $active = Edition::factory()->real()->active()->createOne();
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    withSession(['sems.edition_id' => $rehearsal->id]);

    expect(resolvedOnWeb())->toBe($active->id);
});

it('falls back to the active real edition when the selected edition no longer exists', function (): void {
    $active = Edition::factory()->real()->active()->createOne();
    actingAs(Users::with(Role::Organizer));
    withSession(['sems.edition_id' => 999]);

    expect(resolvedOnWeb())->toBe($active->id);
});

it('ignores a session value that is not a whole number', function (): void {
    $active = Edition::factory()->real()->active()->createOne();
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    actingAs(Users::with(Role::Organizer));
    withSession(['sems.edition_id' => (string) $rehearsal->id]);

    expect(resolvedOnWeb())->toBe($active->id);
});

it('returns nothing when no edition is active, none is selected and no rehearsal edition is open', function (): void {
    Edition::factory()->real()->draft()->createOne();
    Edition::factory()->real()->closed()->createOne();
    Edition::factory()->rehearsal()->closed()->createOne();
    actingAs(Users::with(Role::Organizer));

    expect(resolvedOnWeb())->toBeNull();
});

function disableRehearsalVisibility(): void
{
    DB::table('settings')->insert([
        'key' => 'flags.rehearsal_visible',
        'value' => json_encode(false),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('falls back to the only open rehearsal edition for every role when no real edition is active and nothing is selected', function (Role $role, string $status): void {
    $rehearsal = $status === 'draft' ? Edition::factory()->rehearsal()->draft()->createOne() : Edition::factory()->rehearsal()->active()->createOne();
    Edition::factory()->rehearsal()->closed()->createOne();
    Edition::factory()->real()->draft()->createOne();
    actingAs(Users::with($role));

    expect(resolvedOnWeb())->toBe($rehearsal->id);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
])->with([
    'draft, which is what a new rehearsal edition is' => 'draft',
    'active' => 'active',
]);

it('does not fall back to the rehearsal edition while the rehearsal visibility flag is off', function (): void {
    Edition::factory()->rehearsal()->draft()->createOne();
    disableRehearsalVisibility();
    actingAs(Users::with(Role::Tabulator));

    expect(resolvedOnWeb())->toBeNull();
});

it('does not guess between two open rehearsal editions', function (): void {
    Edition::factory()->rehearsal()->draft()->createOne();
    Edition::factory()->rehearsal()->active()->createOne();
    actingAs(Users::with(Role::Tabulator));

    expect(resolvedOnWeb())->toBeNull();
});

it('does not fall back to a closed rehearsal edition', function (): void {
    Edition::factory()->rehearsal()->closed()->createOne();
    actingAs(Users::with(Role::Publication));

    expect(resolvedOnWeb())->toBeNull();
});

it('lets the active real edition win over the only open rehearsal edition', function (): void {
    $real = Edition::factory()->real()->active()->createOne();
    Edition::factory()->rehearsal()->draft()->createOne();
    actingAs(Users::with(Role::Tabulator));

    expect(resolvedOnWeb())->toBe($real->id);
});

it('lets a selection of an SSG officer win over the rehearsal fallback', function (): void {
    $draft = Edition::factory()->real()->draft()->createOne();
    Edition::factory()->rehearsal()->draft()->createOne();
    actingAs(Users::with(Role::Organizer));
    withSession(['sems.edition_id' => $draft->id]);

    expect(resolvedOnWeb())->toBe($draft->id);
});

it('hands API requests and console code the only open rehearsal edition as well', function (): void {
    $rehearsal = Edition::factory()->rehearsal()->draft()->createOne();
    actingAs(Users::with(Role::Tabulator));

    expect(resolvedOnApi())->toBe($rehearsal->id)
        ->and(app(CurrentEdition::class)->resolve()?->id)->toBe($rehearsal->id);
});

it('never offers a rehearsal edition as the active real edition', function (): void {
    Edition::factory()->rehearsal()->draft()->createOne();
    Edition::factory()->rehearsal()->active()->createOne();
    actingAs(Users::with(Role::Tabulator));

    expect(app(CurrentEdition::class)->activeReal())->toBeNull();
});

it('hands API requests the active real edition because they carry no session selection', function (): void {
    $active = Edition::factory()->real()->active()->createOne();
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    actingAs(Users::with(Role::Organizer));
    withSession(['sems.edition_id' => $rehearsal->id]);

    expect(resolvedOnApi())->toBe($active->id);
});

it('hands console code the active real edition', function (): void {
    $active = Edition::factory()->real()->active()->createOne();
    Edition::factory()->rehearsal()->active()->createOne();

    expect(app(CurrentEdition::class)->resolve()?->id)->toBe($active->id);
});

it('ignores a selected rehearsal edition while the rehearsal visibility flag is off, but keeps a selected real edition', function (): void {
    $active = Edition::factory()->real()->active()->createOne();
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    $closed = Edition::factory()->real()->closed()->createOne();
    DB::table('settings')->insert([
        'key' => 'flags.rehearsal_visible',
        'value' => json_encode(false),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    actingAs(Users::with(Role::Organizer));

    withSession(['sems.edition_id' => $rehearsal->id]);
    expect(resolvedOnWeb())->toBe($active->id);

    withSession(['sems.edition_id' => $closed->id]);
    expect(resolvedOnWeb())->toBe($closed->id);
});

it('finds an edition by id as a data object and returns null for an unknown id', function (): void {
    $edition = Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);
    $current = app(CurrentEdition::class);

    $found = $current->find($edition->id);

    expect($found)->toBeInstanceOf(EditionData::class)
        ->and($found?->name)->toBe('Training run')
        ->and($found?->kind)->toBe(EditionKind::Rehearsal)
        ->and($current->find($edition->id + 1))->toBeNull();
});

it('returns the active real edition even when the selection points elsewhere', function (): void {
    $active = Edition::factory()->real()->active()->createOne();
    Edition::factory()->rehearsal()->active()->createOne();

    expect(app(CurrentEdition::class)->activeReal()?->id)->toBe($active->id);
});

it('returns no active real edition when only rehearsal or inactive editions exist', function (): void {
    Edition::factory()->rehearsal()->active()->createOne();
    Edition::factory()->real()->draft()->createOne();

    expect(app(CurrentEdition::class)->activeReal())->toBeNull();
});

it('lists every edition newest year first, then latest start, then latest id', function (): void {
    $older = Edition::factory()->createOne(['year' => 2025, 'starts_on' => '2025-12-01', 'ends_on' => '2025-12-08']);
    $earlyThisYear = Edition::factory()->createOne(['year' => 2026, 'starts_on' => '2026-11-28', 'ends_on' => '2026-12-05']);
    $firstTwin = Edition::factory()->createOne(['year' => 2026, 'starts_on' => '2026-12-12']);
    $secondTwin = Edition::factory()->createOne(['year' => 2026, 'starts_on' => '2026-12-12']);

    $ids = array_map(fn (EditionData $edition): int => $edition->id, app(CurrentEdition::class)->all());

    expect($ids)->toBe([$secondTwin->id, $firstTwin->id, $earlyThisYear->id, $older->id]);
});

it('lists no editions as an empty array', function (): void {
    expect(app(CurrentEdition::class)->all())->toBe([]);
});

it('offers only the active real edition to the public pages while one is active', function (): void {
    Edition::factory()->real()->closed()->createOne(['year' => 2027]);
    Edition::factory()->rehearsal()->active()->createOne(['year' => 2028]);
    $active = Edition::factory()->real()->active()->createOne(['year' => 2026]);

    $ids = array_map(fn (EditionData $edition): int => $edition->id, app(CurrentEdition::class)->publicCandidates());

    expect($ids)->toBe([$active->id]);
});

it('offers the closed real editions newest first to the public pages when none is active', function (): void {
    $older = Edition::factory()->real()->closed()->createOne(['year' => 2025]);
    $newer = Edition::factory()->real()->closed()->createOne(['year' => 2026]);
    Edition::factory()->rehearsal()->closed()->createOne(['year' => 2027]);
    Edition::factory()->real()->draft()->createOne(['year' => 2027]);

    $ids = array_map(fn (EditionData $edition): int => $edition->id, app(CurrentEdition::class)->publicCandidates());

    expect($ids)->toBe([$newer->id, $older->id]);
});
