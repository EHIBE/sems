<?php

declare(strict_types=1);

use App\Features\Settings\Models\Setting;
use App\Features\Settings\Tests\Support\Users;
use App\Filament\Organizer\Pages\PrivacyNoticePage;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\castAsJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
});

it('opens for the organizer', function (): void {
    actingAs(Users::with(Role::Organizer));

    get('/organizer/privacy-notice')
        ->assertOk()
        ->assertSee('Privacy notice')
        ->assertSee('Shown on the staff login page')
        ->assertDontSee('Queue age alert (minutes)');
});

it('answers every other role with 403 at the panel door', function (Role $role): void {
    actingAs(Users::with($role));

    get('/organizer/privacy-notice')->assertForbidden();
})->with([Role::Admin, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('sends a guest to the panel login', function (): void {
    get('/organizer/privacy-notice')->assertRedirect('/organizer/login');
});

it('grants the page policy to the organizer and the admin', function (Role $role, bool $allowed): void {
    actingAs(Users::with($role));

    expect(PrivacyNoticePage::canAccess())->toBe($allowed);
})->with([
    'organizer' => [Role::Organizer, true],
    'admin' => [Role::Admin, true],
    'tabulator' => [Role::Tabulator, false],
    'publication' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses to mount for a role outside the page policy', function (Role $role): void {
    actingAs(Users::with($role));

    Livewire::test(PrivacyNoticePage::class)->assertForbidden();
})->with([Role::Tabulator, Role::Publication, Role::Volunteer]);

it('opens with an empty notice until one is written', function (): void {
    actingAs(Users::with(Role::Organizer));

    Livewire::test(PrivacyNoticePage::class)->assertFormSet(['privacy_notice' => '']);
});

it('shows the stored notice', function (): void {
    Setting::query()->create(['key' => 'privacy.notice', 'value' => 'We keep scores only.']);
    actingAs(Users::with(Role::Organizer));

    Livewire::test(PrivacyNoticePage::class)->assertFormSet(['privacy_notice' => 'We keep scores only.']);
});

it('saves the notice, audits it and serves it through the public endpoint', function (): void {
    $officer = Users::with(Role::Organizer);
    actingAs($officer);

    Livewire::test(PrivacyNoticePage::class)
        ->fillForm(['privacy_notice' => 'We keep scores only.'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Settings saved');

    expect(app(SettingsReader::class)->string(SettingKey::PrivacyNotice))->toBe('We keep scores only.');

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(1);
    assertDatabaseHas('audit_log', [
        'action' => 'settings.updated',
        'actor_type' => 'user',
        'actor_id' => $officer->getAuthIdentifier(),
        'subject_type' => 'setting',
        'before' => castAsJson(['key' => 'privacy.notice', 'value' => '']),
        'after' => castAsJson(['key' => 'privacy.notice', 'value' => 'We keep scores only.']),
    ]);

    getJson('/api/v1/privacy-notice')->assertExactJson(['notice' => 'We keep scores only.']);
});

it('clears the notice when the text is emptied', function (): void {
    Setting::query()->create(['key' => 'privacy.notice', 'value' => 'We keep scores only.']);
    actingAs(Users::with(Role::Organizer));

    Livewire::test(PrivacyNoticePage::class)
        ->fillForm(['privacy_notice' => ''])
        ->call('save')
        ->assertNotified('Settings saved');

    expect(app(SettingsReader::class)->string(SettingKey::PrivacyNotice))->toBe('');
});

it('rejects a notice above the maximum length and keeps the stored one', function (): void {
    Setting::query()->create(['key' => 'privacy.notice', 'value' => 'We keep scores only.']);
    actingAs(Users::with(Role::Organizer));

    Livewire::test(PrivacyNoticePage::class)
        ->fillForm(['privacy_notice' => str_repeat('a', 5001)])
        ->call('save')
        ->assertHasFormErrors(['privacy_notice']);

    expect(app(SettingsReader::class)->string(SettingKey::PrivacyNotice))->toBe('We keep scores only.');

    assertDatabaseCount('audit_log', 0);
});

it('says so and writes nothing when the notice did not change', function (): void {
    actingAs(Users::with(Role::Organizer));

    Livewire::test(PrivacyNoticePage::class)
        ->call('save')
        ->assertNotified('No changes to save');

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
});

it('ignores a value forged for a setting the page does not offer', function (): void {
    actingAs(Users::with(Role::Organizer));

    Livewire::test(PrivacyNoticePage::class)
        ->set('data.verification_sla_minutes', 1)
        ->call('save')
        ->assertNotified('No changes to save');

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
});

it('refuses a forged save once the signed-in user has lost access', function (): void {
    actingAs(Users::with(Role::Organizer));
    $page = Livewire::test(PrivacyNoticePage::class)->fillForm(['privacy_notice' => 'Forged notice']);

    actingAs(Users::with(Role::Publication));
    $page->call('save')->assertForbidden();

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseCount('audit_log', 0);
});

it('keeps markup in the notice as text and never renders it as html', function (): void {
    Setting::query()->create(['key' => 'privacy.notice', 'value' => '<b>Bold claim</b>']);
    actingAs(Users::with(Role::Organizer));

    get('/organizer/privacy-notice')
        ->assertOk()
        ->assertDontSee('<b>Bold claim</b>', false);
});
