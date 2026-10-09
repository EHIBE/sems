<?php

declare(strict_types=1);

use App\Features\Settings\Filament\Jpg\Pages\SystemSettingsPage;
use App\Features\Settings\Models\Setting;
use App\Features\Settings\Tests\Support\Users;
use App\Features\Settings\Tests\Support\ViewOnlySettingPolicy;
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
    Filament::setCurrentPanel('jpg');
});

it('opens for the jpg administrator with both setting groups', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    get('/jpg/system-settings')
        ->assertOk()
        ->assertSee('System settings')
        ->assertSee('Timeouts and thresholds')
        ->assertSee('Queue age alert (minutes)')
        ->assertSee('Feature flags')
        ->assertSee('Maintenance banner text')
        ->assertDontSee('Privacy notice');
});

it('answers every other role with 403 at the panel door', function (Role $role): void {
    actingAs(Users::with($role));

    get('/jpg/system-settings')->assertForbidden();
})->with([Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('sends a guest to the panel login', function (): void {
    get('/jpg/system-settings')->assertRedirect('/jpg/login');
});

it('grants the page policy to the jpg administrator only', function (Role $role, bool $allowed): void {
    actingAs(Users::with($role));

    expect(SystemSettingsPage::canAccess())->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, false],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the page policy to a guest', function (): void {
    expect(SystemSettingsPage::canAccess())->toBeFalse();
});

it('refuses to mount for a role outside the page policy', function (Role $role): void {
    actingAs(Users::with($role));

    Livewire::test(SystemSettingsPage::class)->assertForbidden();
})->with([Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('opens with the documented defaults', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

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
        'flags_rehearsal_visible' => true,
        'flags_maintenance_banner' => false,
        'maintenance_banner_text' => '',
        'flags_backup_frequent' => false,
    ]);
});

it('shows the default of each number as its placeholder', function (string $field, string $placeholder): void {
    actingAs(Users::with(Role::JpgAdmin));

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
    actingAs(Users::with(Role::JpgAdmin));

    Livewire::test(SystemSettingsPage::class)->assertFormSet([
        'verification_sla_minutes' => 45,
        'flags_maintenance_banner' => true,
    ]);
});

it('saves only the changed values, audits each one and shows them to the reader', function (): void {
    $admin = Users::with(Role::JpgAdmin);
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

    assertDatabaseCount('settings', 3);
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
    actingAs(Users::with(Role::JpgAdmin));

    Livewire::test(SystemSettingsPage::class)
        ->fillForm(['flags_maintenance_banner' => false, 'maintenance_banner_text' => ''])
        ->call('save')
        ->assertNotified('Settings saved');

    $reader = app(SettingsReader::class);

    expect($reader->boolean(SettingKey::FlagMaintenanceBanner))->toBeFalse()
        ->and($reader->string(SettingKey::MaintenanceBannerText))->toBe('');
});

it('says so and writes nothing when nothing changed', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    Livewire::test(SystemSettingsPage::class)
        ->call('save')
        ->assertNotified('No changes to save');

    assertDatabaseCount('settings', 0);
    assertDatabaseCount('audit_log', 0);
});

it('rejects a malformed or out-of-range number and saves nothing', function (mixed $input): void {
    actingAs(Users::with(Role::JpgAdmin));

    Livewire::test(SystemSettingsPage::class)
        ->fillForm(['verification_sla_minutes' => $input])
        ->call('save')
        ->assertHasFormErrors(['verification_sla_minutes']);

    assertDatabaseCount('settings', 0);
    assertDatabaseCount('audit_log', 0);
})->with([
    'below zero' => -1,
    'above the maximum' => 10081,
    'blank' => null,
    'text' => 'soon',
    'a fraction' => 1.5,
]);

it('ignores a value forged for a setting the page does not offer', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    Livewire::test(SystemSettingsPage::class)
        ->set('data.privacy_notice', 'forged')
        ->call('save')
        ->assertNotified('No changes to save');

    assertDatabaseMissing('settings', ['key' => 'privacy.notice']);
});

it('refuses a forged save once the signed-in user has lost access', function (): void {
    actingAs(Users::with(Role::JpgAdmin));
    $page = Livewire::test(SystemSettingsPage::class)->fillForm(['verification_sla_minutes' => 99]);

    actingAs(Users::with(Role::SsgOfficer));
    $page->call('save')->assertForbidden();

    assertDatabaseCount('settings', 0);
    assertDatabaseCount('audit_log', 0);
});

it('shows an error and audits the refusal when the action denies a save the page allowed', function (): void {
    $admin = Users::with(Role::JpgAdmin);
    actingAs($admin);
    Gate::policy(Setting::class, ViewOnlySettingPolicy::class);

    Livewire::test(SystemSettingsPage::class)
        ->fillForm(['verification_sla_minutes' => 45])
        ->call('save')
        ->assertNotified('Settings not saved');

    assertDatabaseCount('settings', 0);
    assertDatabaseHas('audit_log', [
        'action' => 'auth.denied',
        'actor_id' => $admin->getAuthIdentifier(),
        'reason' => 'settings.update refused for verification.sla_minutes',
    ]);
});
