<?php

declare(strict_types=1);

use App\Features\Settings\Models\Setting;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

function storeMaintenanceBanner(bool $isOn, string $text): void
{
    Setting::query()->create(['key' => 'flags.maintenance_banner', 'value' => $isOn]);
    Setting::query()->create(['key' => 'maintenance.banner_text', 'value' => $text]);
}

it('serves the saved text to the apps only while the flag is on', function (bool $isOn, string $text, string $expected): void {
    storeMaintenanceBanner($isOn, $text);

    getJson('/api/v1/maintenance-banner')
        ->assertOk()
        ->assertExactJson(['banner' => $expected]);
})->with([
    'on' => [true, 'Back at 5 pm', 'Back at 5 pm'],
    'off' => [false, 'Back at 5 pm', ''],
    'on with blank text' => [true, '   ', ''],
]);

it('serves nothing before any setting is saved', function (): void {
    getJson('/api/v1/maintenance-banner')->assertExactJson(['banner' => '']);
});

it('is served at a stable named route', function (): void {
    expect(route('maintenance-banner.show', absolute: false))->toBe('/api/v1/maintenance-banner');
});

it('shows the escaped banner on every panel login while the flag is on', function (string $panel): void {
    storeMaintenanceBanner(true, '<b>Back</b> at 5 pm');

    get('/'.$panel.'/login')
        ->assertOk()
        ->assertSee('sems-maintenance-band', false)
        ->assertSee('&lt;b&gt;Back&lt;/b&gt; at 5 pm', false)
        ->assertDontSee('<b>Back</b>', false);
})->with(['admin', 'organizer', 'tabulator', 'publication']);

it('renders no panel banner while the flag is off', function (): void {
    storeMaintenanceBanner(false, 'Back at 5 pm');

    get('/organizer/login')
        ->assertOk()
        ->assertDontSee('sems-maintenance-band', false)
        ->assertDontSee('Back at 5 pm');
});

it('shares the banner with the public pages', function (bool $isOn, string $expected): void {
    storeMaintenanceBanner($isOn, 'Back at 5 pm');

    get(route('schedule'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('maintenance', $expected));
})->with([
    'on' => [true, 'Back at 5 pm'],
    'off' => [false, ''],
]);
