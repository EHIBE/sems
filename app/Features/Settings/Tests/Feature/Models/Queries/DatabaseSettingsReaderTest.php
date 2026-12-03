<?php

declare(strict_types=1);

use App\Features\Settings\Models\Queries\DatabaseSettingsReader;
use App\Features\Settings\Models\Setting;
use App\Features\Settings\Tests\Support\EditionRows;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Settings\SettingType;
use Illuminate\Support\Facades\DB;

it('returns the documented default when nothing is stored', function (SettingKey $key, int|bool|string $default): void {
    $reader = app(SettingsReader::class);

    $value = match ($key->type()) {
        SettingType::Integer => $reader->integer($key),
        SettingType::Boolean => $reader->boolean($key),
        SettingType::String, SettingType::Colour, SettingType::Image => $reader->string($key),
    };

    expect($value)->toBe($default);
})->with([
    'queue age alert' => [SettingKey::VerificationSlaMinutes, 30],
    'claim expiry' => [SettingKey::VerificationClaimMinutes, 10],
    'edit window' => [SettingKey::SubmissionsEditWindowMinutes, 10],
    'idle timeout' => [SettingKey::AccountsIdleTimeoutMinutes, 120],
    'failed jobs threshold' => [SettingKey::HealthFailedJobsThreshold, 1],
    'release lag alert' => [SettingKey::HealthReleaseLagMinutes, 5],
    'scheduler stale alert' => [SettingKey::HealthSchedulerStaleMinutes, 3],
    'realtime notifications flag' => [SettingKey::FlagReverbNotifications, true],
    'database notifications flag' => [SettingKey::FlagDatabaseNotifications, true],
    'telegram notifications flag, off until an admin turns it on' => [SettingKey::FlagTelegramNotifications, false],
    'tabulator telegram group' => [SettingKey::TelegramChatTabulator, ''],
    'rehearsal visibility flag' => [SettingKey::FlagRehearsalVisible, true],
    'maintenance banner flag' => [SettingKey::FlagMaintenanceBanner, false],
    'frequent backups flag' => [SettingKey::FlagFrequentBackups, false],
    'privacy notice' => [SettingKey::PrivacyNotice, ''],
    'maintenance banner text' => [SettingKey::MaintenanceBannerText, ''],
    'public category filter, off until the organizer turns it on' => [SettingKey::PublicCategoryFilter, false],
]);

it('returns the stored global value instead of the default', function (): void {
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 45]);
    Setting::query()->create(['key' => 'flags.maintenance_banner', 'value' => true]);
    Setting::query()->create(['key' => 'privacy.notice', 'value' => 'We keep scores only.']);

    $reader = app(SettingsReader::class);

    expect($reader->integer(SettingKey::VerificationSlaMinutes))->toBe(45)
        ->and($reader->boolean(SettingKey::FlagMaintenanceBanner))->toBeTrue()
        ->and($reader->string(SettingKey::PrivacyNotice))->toBe('We keep scores only.');
});

it('keeps a stored false and an empty string instead of falling back to the default', function (): void {
    Setting::query()->create(['key' => 'flags.rehearsal_visible', 'value' => false]);
    Setting::query()->create(['key' => 'maintenance.banner_text', 'value' => '']);

    $reader = app(SettingsReader::class);

    expect($reader->boolean(SettingKey::FlagRehearsalVisible))->toBeFalse()
        ->and($reader->string(SettingKey::MaintenanceBannerText))->toBe('');
});

it('prefers the edition value over the global value and leaves other editions on the global value', function (): void {
    $edition = EditionRows::insert();
    $otherEdition = EditionRows::insert('Another edition');
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 45]);
    Setting::query()->create(['edition_id' => $edition, 'key' => 'verification.sla_minutes', 'value' => 20]);

    $reader = app(SettingsReader::class);

    expect($reader->integer(SettingKey::VerificationSlaMinutes, $edition))->toBe(20)
        ->and($reader->integer(SettingKey::VerificationSlaMinutes, $otherEdition))->toBe(45)
        ->and($reader->integer(SettingKey::VerificationSlaMinutes))->toBe(45);
});

it('ignores edition values when no edition is asked for', function (): void {
    Setting::query()->create(['edition_id' => EditionRows::insert(), 'key' => 'verification.sla_minutes', 'value' => 20]);

    expect(app(SettingsReader::class)->integer(SettingKey::VerificationSlaMinutes))->toBe(30);
});

it('falls back to the default when the stored value has the wrong type', function (): void {
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 'soon']);

    expect(app(SettingsReader::class)->integer(SettingKey::VerificationSlaMinutes))->toBe(30);
});

it('refuses to read a key through the wrong type accessor', function (SettingType $readAs, SettingKey $key): void {
    $reader = app(SettingsReader::class);

    expect(fn (): int|bool|string => match ($readAs) {
        SettingType::Integer => $reader->integer($key),
        SettingType::Boolean => $reader->boolean($key),
        SettingType::String, SettingType::Colour, SettingType::Image => $reader->string($key),
    })->toThrow(InvalidArgumentException::class);
})->with([
    'integer read of a flag' => [SettingType::Integer, SettingKey::FlagMaintenanceBanner],
    'boolean read of a threshold' => [SettingType::Boolean, SettingKey::VerificationSlaMinutes],
    'string read of a threshold' => [SettingType::String, SettingKey::VerificationSlaMinutes],
    'integer read of the notice' => [SettingType::Integer, SettingKey::PrivacyNotice],
]);

it('serves the first read for the rest of the request until it is flushed', function (): void {
    $setting = Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 45]);
    $reader = app(DatabaseSettingsReader::class);
    $reader->integer(SettingKey::VerificationSlaMinutes);

    $setting->update(['value' => 60]);

    expect($reader->integer(SettingKey::VerificationSlaMinutes))->toBe(45);

    $reader->flush();

    expect($reader->integer(SettingKey::VerificationSlaMinutes))->toBe(60);
});

it('shares one reader between the contract and the concrete class within a request', function (): void {
    expect(app(SettingsReader::class))->toBe(app(DatabaseSettingsReader::class));
});

it('reads every global setting of a request with one query', function (): void {
    Setting::query()->updateOrCreate(['key' => 'branding.organisation.name', 'edition_id' => null], ['value' => 'Org']);
    $reader = app(DatabaseSettingsReader::class);
    DB::enableQueryLog();

    $reader->string(SettingKey::BrandingOrganisationName);
    $reader->string(SettingKey::BrandingPublicTitle);
    $reader->string(SettingKey::BrandingOrganisationLogo);
    $reader->integer(SettingKey::VerificationSlaMinutes);

    expect(DB::getQueryLog())->toHaveCount(1)
        ->and($reader->string(SettingKey::BrandingOrganisationName))->toBe('Org');
});

it('ignores a stored logo path that does not name an uploaded logo', function (string $path): void {
    Setting::query()->updateOrCreate(['key' => 'branding.organisation.logo', 'edition_id' => null], ['value' => $path]);

    expect(app(SettingsReader::class)->string(SettingKey::BrandingOrganisationLogo))->toBe('');
})->with(['../../.env', 'branding/../../.env', 'https://example.test/logo.png', 'branding/logo.svg']);

it('reads a stored Telegram chat id and falls back to empty for a malformed one', function (string $stored, string $expected): void {
    Setting::query()->create(['key' => SettingKey::TelegramChatTabulator->value, 'value' => $stored]);

    expect(app(SettingsReader::class)->string(SettingKey::TelegramChatTabulator))->toBe($expected);
})->with([
    'a supergroup id' => ['-1001234567890', '-1001234567890'],
    'text' => ['not-a-chat', ''],
    'a padded id' => [' -100 ', ''],
]);
