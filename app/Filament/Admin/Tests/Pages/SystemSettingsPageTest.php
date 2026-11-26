<?php

declare(strict_types=1);

use App\Features\Settings\Models\Setting;
use App\Features\Settings\Tests\Support\Users;
use App\Features\Settings\Tests\Support\ViewOnlySettingPolicy;
use App\Filament\Admin\Pages\SystemSettingsPage;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\castAsJson;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('opens for the admin with every setting group', function (): void {
    actingAs(Users::with(Role::Admin));

    get('/admin/system-settings')
        ->assertOk()
        ->assertSee('System settings')
        ->assertSee('Timeouts and thresholds')
        ->assertSee('Queue age alert (minutes)')
        ->assertSee('Feature flags')
        ->assertSee('Maintenance banner text')
        ->assertSee('Telegram groups')
        ->assertSee('Tabulator group chat id')
        ->assertDontSee('Privacy notice');
});

it('answers every other role with 403 at the panel door', function (Role $role): void {
    actingAs(Users::with($role));

    get('/admin/system-settings')->assertForbidden();
})->with([Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('sends a guest to the panel login', function (): void {
    get('/admin/system-settings')->assertRedirect('/admin/login');
});

it('grants the page policy to the admin only', function (Role $role, bool $allowed): void {
    actingAs(Users::with($role));

    expect(SystemSettingsPage::canAccess())->toBe($allowed);
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, false],
    'tabulator' => [Role::Tabulator, false],
    'publication' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the page policy to a guest', function (): void {
    expect(SystemSettingsPage::canAccess())->toBeFalse();
});

it('refuses to mount for a role outside the page policy', function (Role $role): void {
    actingAs(Users::with($role));

    Livewire::test(SystemSettingsPage::class)->assertForbidden();
})->with([Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('opens with the documented defaults', function (): void {
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)->assertFormSet([
        'verification_sla_minutes' => 30,
        'verification_claim_minutes' => 10,
        'submissions_edit_window_minutes' => 10,
        'accounts_idle_timeout_minutes' => 120,
        'health_failed_jobs_threshold' => 1,
        'health_release_lag_minutes' => 5,
        'health_scheduler_stale_minutes' => 3,
        'flags_notifications_reverb' => true,
        'flags_notifications_database' => true,
        'flags_notifications_telegram' => false,
        'flags_rehearsal_visible' => true,
        'flags_maintenance_banner' => false,
        'maintenance_banner_text' => '',
        'flags_backup_frequent' => false,
        'telegram_chat_tabulator' => '',
        'telegram_chat_organizer' => '',
        'telegram_chat_publication' => '',
        'telegram_chat_admin' => '',
    ]);
});

it('shows the default of each number as its placeholder', function (string $field, string $placeholder): void {
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)
        ->assertFormFieldExists($field, fn (TextInput $component): bool => $component->getPlaceholder() === $placeholder);
})->with([
    'queue age alert' => ['verification_sla_minutes', '30'],
    'claim expiry' => ['verification_claim_minutes', '10'],
    'edit window' => ['submissions_edit_window_minutes', '10'],
    'idle timeout' => ['accounts_idle_timeout_minutes', '120'],
    'failed jobs threshold' => ['health_failed_jobs_threshold', '1'],
    'release lag alert' => ['health_release_lag_minutes', '5'],
    'scheduler stale alert' => ['health_scheduler_stale_minutes', '3'],
]);

it('shows a stored value in place of the default', function (): void {
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 45]);
    Setting::query()->create(['key' => 'flags.maintenance_banner', 'value' => true]);
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)->assertFormSet([
        'verification_sla_minutes' => 45,
        'flags_maintenance_banner' => true,
    ]);
});

it('saves only the changed values, audits each one and shows them to the reader', function (): void {
    $admin = Users::with(Role::Admin);
    actingAs($admin);

    Livewire::test(SystemSettingsPage::class)
        ->fillForm([
            'verification_sla_minutes' => 45,
            'flags_maintenance_banner' => true,
            'maintenance_banner_text' => 'Back at 5 pm',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Settings saved');

    $reader = app(SettingsReader::class);

    expect($reader->integer(SettingKey::VerificationSlaMinutes))->toBe(45)
        ->and($reader->boolean(SettingKey::FlagMaintenanceBanner))->toBeTrue()
        ->and($reader->string(SettingKey::MaintenanceBannerText))->toBe('Back at 5 pm');

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(3);
    assertDatabaseCount('audit_log', 3);
    assertDatabaseHas('audit_log', [
        'action' => 'settings.updated',
        'actor_type' => 'user',
        'actor_id' => $admin->getAuthIdentifier(),
        'before' => castAsJson(['key' => 'verification.sla_minutes', 'value' => 30]),
        'after' => castAsJson(['key' => 'verification.sla_minutes', 'value' => 45]),
    ]);
});

it('turns a flag off again and clears the banner text', function (): void {
    Setting::query()->create(['key' => 'flags.maintenance_banner', 'value' => true]);
    Setting::query()->create(['key' => 'maintenance.banner_text', 'value' => 'Back at 5 pm']);
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)
        ->fillForm(['flags_maintenance_banner' => false, 'maintenance_banner_text' => ''])
        ->call('save')
        ->assertNotified('Settings saved');

    $reader = app(SettingsReader::class);

    expect($reader->boolean(SettingKey::FlagMaintenanceBanner))->toBeFalse()
        ->and($reader->string(SettingKey::MaintenanceBannerText))->toBe('');
});

it('says so and writes nothing when nothing changed', function (): void {
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)
        ->call('save')
        ->assertNotified('No changes to save');

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseCount('audit_log', 0);
});

it('rejects a malformed or out-of-range number and saves nothing', function (mixed $input): void {
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)
        ->fillForm(['verification_sla_minutes' => $input])
        ->call('save')
        ->assertHasFormErrors(['verification_sla_minutes']);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseCount('audit_log', 0);
})->with([
    'below zero' => -1,
    'above the maximum' => 10081,
    'blank' => null,
    'text' => 'soon',
    'a fraction' => 1.5,
]);

it('ignores a value forged for a setting the page does not offer', function (): void {
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)
        ->set('data.privacy_notice', 'forged')
        ->call('save')
        ->assertNotified('No changes to save');

    assertDatabaseMissing('settings', ['key' => 'privacy.notice']);
});

it('refuses a forged save once the signed-in user has lost access', function (): void {
    actingAs(Users::with(Role::Admin));
    $page = Livewire::test(SystemSettingsPage::class)->fillForm(['verification_sla_minutes' => 99]);

    actingAs(Users::with(Role::Organizer));
    $page->call('save')->assertForbidden();

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseCount('audit_log', 0);
});

it('shows an error and audits the refusal when the action denies a save the page allowed', function (): void {
    $admin = Users::with(Role::Admin);
    actingAs($admin);
    Gate::policy(Setting::class, ViewOnlySettingPolicy::class);

    Livewire::test(SystemSettingsPage::class)
        ->fillForm(['verification_sla_minutes' => 45])
        ->call('save')
        ->assertNotified('Settings not saved');

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseHas('audit_log', [
        'action' => 'auth.denied',
        'actor_id' => $admin->getAuthIdentifier(),
        'reason' => 'settings.update refused for verification.sla_minutes',
    ]);
});

it('saves a Telegram group chat id for a role', function (): void {
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)
        ->fillForm(['telegram_chat_tabulator' => '-1001234567890', 'flags_notifications_telegram' => true])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Settings saved');

    $reader = app(SettingsReader::class);

    expect($reader->string(SettingKey::TelegramChatTabulator))->toBe('-1001234567890')
        ->and($reader->boolean(SettingKey::FlagTelegramNotifications))->toBeTrue();
});

it('rejects a Telegram chat id that is not a number and saves nothing', function (): void {
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)
        ->fillForm(['telegram_chat_organizer' => '@ssg_group'])
        ->call('save')
        ->assertHasFormErrors(['telegram_chat_organizer']);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
});
