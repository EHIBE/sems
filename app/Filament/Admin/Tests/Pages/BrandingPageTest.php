<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Settings\Models\Setting;
use App\Filament\Admin\Pages\BrandingPage;
use App\Shared\Authorization\Role;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingsReader;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('opens the branding page for the super administrator', function (): void {
    actingAs(User::factory()->superAdmin()->create());

    get('/admin/branding')
        ->assertOk()
        ->assertSee('Organisation and public page')
        ->assertSee('Tabulator panel')
        ->assertSee('Role labels');
});

it('shows the current logo under its upload field', function (): void {
    $path = 'branding/'.str_repeat('a', 40).'.png';
    Storage::disk(Branding::DISK)->put($path, UploadedFile::fake()->image('logo.png', 8, 8)->getContent());
    Setting::query()->updateOrCreate(['key' => 'branding.panel.tabulator.logo', 'edition_id' => null], ['value' => $path]);
    actingAs(User::factory()->superAdmin()->create());

    get('/admin/branding')
        ->assertOk()
        ->assertSee(route(Branding::LOGO_ROUTE, ['file' => basename($path)]), false)
        ->assertSee('No logo uploaded yet.');
});

it('refuses the branding page to an admin and audits the refusal', function (): void {
    actingAs(User::factory()->admin()->create());
    $denials = DB::table('audit_log')->where('action', 'auth.denied')->count();

    get('/admin/branding')->assertForbidden();

    expect(DB::table('audit_log')->where('action', 'auth.denied')->count())->toBe($denials + 1);
});

it('keeps every other panel role out of the admin panel and its branding page', function (Role $role): void {
    actingAs(User::factory()->state(['role' => $role, 'email' => $role->value.'@example.test'])->createOne());

    get('/admin/branding')->assertForbidden();
})->with([Role::Organizer, Role::Tabulator, Role::Publication]);

it('saves labels and colours, uploads a logo and shows them on the panel', function (): void {
    Storage::fake(Branding::DISK);
    $superAdmin = User::factory()->superAdmin()->create();
    actingAs($superAdmin);
    Filament::setCurrentPanel('admin');

    Livewire::test(BrandingPage::class)
        ->set('data.branding_panel_tabulator_label', 'Audit Board')
        ->set('data.branding_panel_tabulator_accent', '#112233')
        ->set('data.branding_panel_tabulator_logo', UploadedFile::fake()->image('logo.png', 8, 8))
        ->call('save')
        ->assertHasNoErrors();

    app(SettingsReader::class)->flush();
    $branding = app(Branding::class);

    expect($branding->panelLabel('tabulator'))->toBe('Audit Board')
        ->and($branding->panelAccent('tabulator')['accent'])->toBe('#112233')
        ->and($branding->panelLogoUrl('tabulator'))->not->toBeNull();

    auth()->logout();

    get('/tabulator/login')->assertSee('Audit Board')->assertSee((string) $branding->panelLogoUrl('tabulator'), false);
});

it('saves no label when a logo that passed the form cannot be decoded', function (): void {
    Storage::fake(Branding::DISK);
    actingAs(User::factory()->superAdmin()->create());
    Filament::setCurrentPanel('admin');
    $truncated = substr(UploadedFile::fake()->image('logo.png', 8, 8)->getContent(), 0, 40);

    Livewire::test(BrandingPage::class)
        ->set('data.branding_panel_tabulator_label', 'Audit Board')
        ->set('data.branding_panel_tabulator_logo', UploadedFile::fake()->createWithContent('logo.png', $truncated))
        ->call('save')
        ->assertNotified('Settings not saved');

    app(SettingsReader::class)->flush();

    expect(app(Branding::class)->panelLabel('tabulator'))->not->toBe('Audit Board')
        ->and(Storage::disk(Branding::DISK)->allFiles())->toBe([]);
});

it('does not save a colour with css in it from the form', function (): void {
    actingAs(User::factory()->superAdmin()->create());
    Filament::setCurrentPanel('admin');

    Livewire::test(BrandingPage::class)
        ->set('data.branding_panel_admin_accent', '#123456;}</style><script>')
        ->call('save')
        ->assertHasErrors(['data.branding_panel_admin_accent']);

    app(SettingsReader::class)->flush();

    expect(app(Branding::class)->panelAccent('admin')['accent'])->toBe('#6E0201');
});
