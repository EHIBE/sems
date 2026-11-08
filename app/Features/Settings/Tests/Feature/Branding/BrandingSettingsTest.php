<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Settings\Actions\ApplySettingChangesAction;
use App\Features\Settings\Actions\UpdateSettingAction;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Exceptions\InvalidSettingValueException;
use App\Features\Settings\Models\Setting;
use App\Shared\Authorization\Role;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Database\Seeders\BrandingSeeder;
use Database\Seeders\BrandingTextSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\seed;

function brandingSave(SettingKey $key, string $value): void
{
    app(UpdateSettingAction::class)->execute(new UpdateSettingData($key, $value), User::factory()->superAdmin()->create()->toActorData());
    app(SettingsReader::class)->flush();
}

it('reads the seeded labels of the deployment', function (): void {
    $branding = app(Branding::class);

    expect($branding->panelLabel('tabulator'))->toBe('COA')
        ->and($branding->panelName('organizer'))->toBe('Supreme Student Government')
        ->and($branding->organisationShortName())->toBe('NDDU');
});

it('falls back to the generic defaults when no branding is stored', function (): void {
    Setting::query()->where('key', 'like', 'branding.%')->delete();
    app(SettingsReader::class)->flush();
    $branding = app(Branding::class);

    expect($branding->panelLabel('tabulator'))->toBe('Tabulator')
        ->and($branding->panelAccent('admin')['accent'])->toBe('#6E0201')
        ->and($branding->organisationLogoUrl())->toBeNull();

    get('/tabulator/login')->assertOk()->assertSee('Sign in to SEMS Tabulator');
});

it('shows a changed label on the login page and the public api without a deploy', function (): void {
    brandingSave(SettingKey::BrandingTabulatorLabel, 'Audit Board');

    get('/tabulator/login')->assertOk()->assertSee('Sign in to SEMS Audit Board');
    getJson('/api/v1/branding')->assertOk()->assertJsonPath('panels.tabulator.label', 'Audit Board');
});

it('escapes a label that carries markup on every screen that shows it', function (): void {
    brandingSave(SettingKey::BrandingTabulatorName, '<script>alert(1)</script>');

    get('/tabulator/login')
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

it('refuses a colour that is not six-digit hex and keeps css out of the page', function (string $colour): void {
    expect(fn () => brandingSave(SettingKey::BrandingTabulatorAccent, $colour))->toThrow(InvalidSettingValueException::class);

    expect(Setting::query()->where('key', SettingKey::BrandingTabulatorAccent->value)->value('value'))->toBe('#243E64');
})->with(['red', '#12345', '#1234567', '#12345G', '#123456;}</style><script>', 'url(javascript:alert(1))']);

it('falls back to the default accent when a stored colour is not hex', function (): void {
    Setting::query()->where('key', SettingKey::BrandingTabulatorAccent->value)->update(['value' => json_encode('red;}</style>', JSON_THROW_ON_ERROR)]);
    app(SettingsReader::class)->flush();

    expect(app(Branding::class)->panelAccent('tabulator')['accent'])->toBe('#243E64');
});

it('refuses a label longer than its limit', function (): void {
    expect(fn () => brandingSave(SettingKey::BrandingTabulatorLabel, str_repeat('A', 21)))->toThrow(InvalidSettingValueException::class);
});

it('refuses an image setting that does not point at an uploaded logo', function (string $path): void {
    expect(fn () => brandingSave(SettingKey::BrandingTabulatorLogo, $path))->toThrow(InvalidSettingValueException::class);
})->with(['../../.env', 'branding/../../.env', 'https://example.test/logo.png', 'branding/logo.svg']);

it('lets only a super administrator change branding and audits a forged attempt', function (Role $role): void {
    $actor = User::factory()->state(['role' => $role, 'email' => $role->value.'@example.test'])->createOne()->toActorData();
    $denials = DB::table('audit_log')->where('action', 'auth.denied')->count();

    expect(fn () => app(ApplySettingChangesAction::class)->execute([new UpdateSettingData(SettingKey::BrandingTabulatorLabel, 'Hijacked')], $actor))
        ->toThrow(ForbiddenException::class);

    expect(app(Branding::class)->panelLabel('tabulator'))->toBe('COA')
        ->and(DB::table('audit_log')->where('action', 'auth.denied')->count())->toBe($denials + 1);
})->with([Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('audits every branding change with its old and new value', function (): void {
    brandingSave(SettingKey::BrandingOrganizerLabel, 'Council');

    $row = DB::table('audit_log')->where('action', 'settings.updated')->latest('id')->first();

    expect(is_string($row?->before) ? $row->before : '')->toContain('SSG')
        ->and(is_string($row?->after) ? $row->after : '')->toContain('Council');
});

it('serves an uploaded logo with its content type and nosniff, and nothing else', function (): void {
    Storage::fake(Branding::DISK);
    seed(BrandingSeeder::class);
    $url = app(Branding::class)->panelLogoUrl('tabulator');

    expect($url)->not->toBeNull();

    get((string) $url)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    get('/branding/'.str_repeat('a', 40).'.png')->assertNotFound();
    get('/branding/..%2F..%2F.env')->assertNotFound();
    get('/branding/logo.svg')->assertNotFound();
});

it('seeds the deployment branding once and changes nothing on a second run', function (): void {
    Storage::fake(Branding::DISK);
    seed(BrandingSeeder::class);
    $rows = Setting::query()->where('key', 'like', 'branding.%')->orderBy('key')->pluck('value', 'key')->all();
    $files = Storage::disk(Branding::DISK)->allFiles();

    seed(BrandingSeeder::class);

    expect(Setting::query()->where('key', 'like', 'branding.%')->orderBy('key')->pluck('value', 'key')->all())->toBe($rows)
        ->and(Storage::disk(Branding::DISK)->allFiles())->toBe($files)
        ->and(count($files))->toBe(6)
        ->and(count($rows))->toBe(count(BrandingTextSeeder::VALUES) + 6);
});

it('keeps a branding value the super administrator changed when the seeder runs again', function (): void {
    brandingSave(SettingKey::BrandingTabulatorLabel, 'Audit Board');

    seed(BrandingTextSeeder::class);
    app(SettingsReader::class)->flush();

    expect(app(Branding::class)->panelLabel('tabulator'))->toBe('Audit Board');
});

it('publishes only branding on the public api and no personal data', function (): void {
    User::factory()->superAdmin()->create(['name' => 'Secret Person', 'email' => 'secret@example.test']);

    getJson('/api/v1/branding')
        ->assertOk()
        ->assertJsonStructure(['organisation' => ['name', 'short_name', 'location', 'logo_url'], 'public' => ['title', 'logo_url'], 'panels' => ['admin', 'organizer', 'tabulator', 'publication'], 'roles'])
        ->assertDontSee('Secret Person')
        ->assertDontSee('secret@example.test');
});
