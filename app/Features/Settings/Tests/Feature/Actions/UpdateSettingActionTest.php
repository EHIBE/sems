<?php

declare(strict_types=1);

use App\Features\Settings\Actions\UpdateSettingAction;
use App\Features\Settings\DTOs\SettingChangeData;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Exceptions\InvalidSettingValueException;
use App\Features\Settings\Models\Setting;
use App\Features\Settings\Tests\Support\Actors;
use App\Features\Settings\Tests\Support\EditionRows;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\castAsJson;
use function Pest\Laravel\instance;

it('creates a global value, audits the change from the default and shows it to the reader at once', function (): void {
    $reader = app(SettingsReader::class);
    $reader->integer(SettingKey::VerificationSlaMinutes);

    $result = app(UpdateSettingAction::class)->execute(
        new UpdateSettingData(SettingKey::VerificationSlaMinutes, 45),
        Actors::user(Role::Admin, 7),
    );

    $setting = Setting::query()->where('key', 'verification.sla_minutes')->sole();

    expect($result)->toEqual(new SettingChangeData(SettingKey::VerificationSlaMinutes, 45, null, true))
        ->and($setting->getAttribute('value'))->toBe(45)
        ->and($setting->edition_id)->toBeNull()
        ->and($reader->integer(SettingKey::VerificationSlaMinutes))->toBe(45);

    assertDatabaseHas('audit_log', [
        'action' => 'settings.updated',
        'actor_type' => 'user',
        'actor_id' => 7,
        'subject_type' => 'setting',
        'subject_id' => $setting->id,
        'edition_id' => null,
        'before' => castAsJson(['key' => 'verification.sla_minutes', 'value' => 30]),
        'after' => castAsJson(['key' => 'verification.sla_minutes', 'value' => 45]),
    ]);
});

it('updates a stored value and audits the previous one', function (): void {
    Setting::query()->create(['key' => 'flags.maintenance_banner', 'value' => false]);

    $result = app(UpdateSettingAction::class)->execute(
        new UpdateSettingData(SettingKey::FlagMaintenanceBanner, true),
        Actors::user(Role::Admin, 7),
    );

    expect($result->changed)->toBeTrue()
        ->and(Setting::query()->where('key', 'flags.maintenance_banner')->sole()->getAttribute('value'))->toBeTrue()
        ->and(app(SettingsReader::class)->boolean(SettingKey::FlagMaintenanceBanner))->toBeTrue();

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(1);
    assertDatabaseHas('audit_log', [
        'action' => 'settings.updated',
        'before' => castAsJson(['key' => 'flags.maintenance_banner', 'value' => false]),
        'after' => castAsJson(['key' => 'flags.maintenance_banner', 'value' => true]),
    ]);
});

it('does nothing and writes no audit row when the value is already stored', function (): void {
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 45]);

    $result = app(UpdateSettingAction::class)->execute(
        new UpdateSettingData(SettingKey::VerificationSlaMinutes, 45),
        Actors::user(Role::Admin),
    );

    expect($result->changed)->toBeFalse();

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(1);
    assertDatabaseCount('audit_log', 0);
});

it('stores an edition value without touching the global value', function (): void {
    $edition = EditionRows::insert();
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 45]);

    $result = app(UpdateSettingAction::class)->execute(
        new UpdateSettingData(SettingKey::VerificationSlaMinutes, 20, $edition),
        Actors::user(Role::Admin, 7),
    );

    $reader = app(SettingsReader::class);

    expect($result->editionId)->toBe($edition)
        ->and($reader->integer(SettingKey::VerificationSlaMinutes, $edition))->toBe(20)
        ->and($reader->integer(SettingKey::VerificationSlaMinutes))->toBe(45);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(2);
    assertDatabaseHas('audit_log', [
        'action' => 'settings.updated',
        'edition_id' => $edition,
        'before' => castAsJson(['key' => 'verification.sla_minutes', 'value' => 30]),
        'after' => castAsJson(['key' => 'verification.sla_minutes', 'value' => 20]),
    ]);
});

it('rejects a value of the wrong type or range without writing anything', function (SettingKey $key, int|bool|string $value): void {
    $execute = fn (): SettingChangeData => app(UpdateSettingAction::class)->execute(
        new UpdateSettingData($key, $value),
        Actors::user(Role::Admin),
    );

    expect($execute)->toThrow(InvalidSettingValueException::class);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseCount('audit_log', 0);
})->with([
    'a negative number of minutes' => [SettingKey::VerificationSlaMinutes, -1],
    'minutes above the maximum' => [SettingKey::VerificationSlaMinutes, 10081],
    'a number sent as text' => [SettingKey::VerificationSlaMinutes, '30'],
    'a number sent as a flag' => [SettingKey::VerificationSlaMinutes, true],
    'a flag sent as a number' => [SettingKey::FlagMaintenanceBanner, 1],
    'a flag sent as text' => [SettingKey::FlagMaintenanceBanner, 'yes'],
    'text sent as a number' => [SettingKey::PrivacyNotice, 7],
    'text sent as a flag' => [SettingKey::PrivacyNotice, false],
    'text above the maximum length' => [SettingKey::PrivacyNotice, str_repeat('a', 5001)],
    'text that is not valid UTF-8' => [SettingKey::MaintenanceBannerText, "\xC3\x28"],
    'a chat id with letters' => [SettingKey::TelegramChatTabulator, '-100abc'],
    'a chat id with a leading zero' => [SettingKey::TelegramChatTabulator, '0123'],
    'a chat id with spaces' => [SettingKey::TelegramChatOrganizer, ' -1001 '],
    'a chat id above 16 digits' => [SettingKey::TelegramChatAdmin, '-12345678901234567'],
    'a chat id sent as a number' => [SettingKey::TelegramChatPublication, -100123],
]);

it('names the setting in the problem document of an invalid value', function (SettingKey $key, int|bool|string $value, string $message): void {
    $execute = fn (): SettingChangeData => app(UpdateSettingAction::class)->execute(
        new UpdateSettingData($key, $value),
        Actors::user(Role::Admin),
    );

    $exception = Thrown::by($execute, InvalidSettingValueException::class);

    expect($exception->getMessage())->toBe($message)
        ->and($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemExtensions())->toBe(['errors' => [$key->value => [$message]]]);
})->with([
    'a number' => [SettingKey::VerificationSlaMinutes, -1, 'Queue age alert (minutes) must be a whole number from 0 to 10080.'],
    'a flag' => [SettingKey::FlagMaintenanceBanner, 'yes', 'Maintenance banner must be on or off.'],
    'text' => [SettingKey::PrivacyNotice, str_repeat('a', 5001), 'Privacy notice must be valid text of at most 5000 characters.'],
    'a chat id' => [SettingKey::TelegramChatTabulator, 'abc', 'Tabulator group chat id must be a Telegram chat id such as -1001234567890, or empty.'],
]);

it('accepts the limits of each type and keeps the stored type', function (SettingKey $key, int|bool|string $value): void {
    app(UpdateSettingAction::class)->execute(new UpdateSettingData($key, $value), Actors::user(Role::Admin));

    expect(Setting::query()->where('key', $key->value)->sole()->getAttribute('value'))->toBe($value);
})->with([
    'zero minutes' => [SettingKey::VerificationSlaMinutes, 0],
    'the maximum minutes' => [SettingKey::VerificationSlaMinutes, 10080],
    'a flag turned off' => [SettingKey::FlagRehearsalVisible, false],
    'a flag turned on' => [SettingKey::FlagMaintenanceBanner, true],
    'an empty notice' => [SettingKey::PrivacyNotice, ''],
    'a notice of exactly the maximum length' => [SettingKey::PrivacyNotice, str_repeat('a', 5000)],
    'a notice of multibyte characters at the maximum length' => [SettingKey::PrivacyNotice, str_repeat('é', 5000)],
    'a supergroup chat id' => [SettingKey::TelegramChatTabulator, '-1001234567890'],
    'a private chat id' => [SettingKey::TelegramChatAdmin, '123456789'],
    'an empty chat id' => [SettingKey::TelegramChatOrganizer, ''],
    'the Telegram flag turned on' => [SettingKey::FlagTelegramNotifications, true],
]);

it('rejects an edition id that is not a positive number', function (int $editionId): void {
    $execute = fn (): SettingChangeData => app(UpdateSettingAction::class)->execute(
        new UpdateSettingData(SettingKey::VerificationSlaMinutes, 45, $editionId),
        Actors::user(Role::Admin),
    );

    expect($execute)->toThrow(InvalidSettingValueException::class, 'The edition must be a positive number.');

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
})->with([
    'zero' => 0,
    'a negative number' => -3,
]);

it('lets an actor change the groups it may edit', function (ActorData $actor, SettingKey $key, int|bool|string $value): void {
    app(UpdateSettingAction::class)->execute(new UpdateSettingData($key, $value), $actor);

    assertDatabaseHas('settings', ['key' => $key->value, 'edition_id' => null]);
    assertDatabaseHas('audit_log', ['action' => 'settings.updated', 'actor_type' => 'user', 'actor_id' => $actor->id]);
})->with([
    'admin on thresholds' => [Actors::user(Role::Admin, 2), SettingKey::VerificationSlaMinutes, 45],
    'admin on flags' => [Actors::user(Role::Admin, 2), SettingKey::FlagMaintenanceBanner, true],
    'admin on the privacy notice' => [Actors::user(Role::Admin, 2), SettingKey::PrivacyNotice, 'Notice text'],
    'organizer on the privacy notice' => [Actors::user(Role::Organizer, 3), SettingKey::PrivacyNotice, 'Notice text'],
]);

it('refuses an actor outside the group, audits the denial and writes nothing', function (ActorData $actor, SettingKey $key, int|bool|string $value): void {
    $execute = fn (): SettingChangeData => app(UpdateSettingAction::class)->execute(new UpdateSettingData($key, $value), $actor);

    expect($execute)->toThrow(ForbiddenException::class, 'You are not allowed to change this setting.');

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseMissing('audit_log', ['action' => 'settings.updated']);
    assertDatabaseHas('audit_log', [
        'action' => 'auth.denied',
        'actor_type' => $actor->kind->value,
        'actor_id' => $actor->id,
        'subject_type' => 'setting',
        'subject_id' => null,
        'reason' => 'settings.update refused for '.$key->value,
    ]);
})->with(function (): array {
    $sample = [
        'thresholds' => [SettingKey::VerificationSlaMinutes, 45],
        'flags' => [SettingKey::FlagMaintenanceBanner, true],
        'privacy' => [SettingKey::PrivacyNotice, 'Notice text'],
    ];
    $refused = [
        'organizer' => [Actors::user(Role::Organizer, 3), ['thresholds', 'flags']],
        'tabulator' => [Actors::user(Role::Tabulator, 4), ['thresholds', 'flags', 'privacy']],
        'publication' => [Actors::user(Role::Publication, 5), ['thresholds', 'flags', 'privacy']],
        'volunteer' => [Actors::user(Role::Volunteer, 6), ['thresholds', 'flags', 'privacy']],
        'judge' => [Actors::judge(8), ['thresholds', 'flags', 'privacy']],
        'system' => [ActorData::system(), ['thresholds', 'flags', 'privacy']],
    ];
    $rows = [];

    foreach ($refused as $label => [$actor, $groups]) {
        foreach ($groups as $group) {
            $rows[$label.' on '.$group] = [$actor, ...$sample[$group]];
        }
    }

    return $rows;
});

it('keeps the stored value when a refused actor tries to overwrite it', function (): void {
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 45]);

    $execute = fn (): SettingChangeData => app(UpdateSettingAction::class)->execute(
        new UpdateSettingData(SettingKey::VerificationSlaMinutes, 5),
        Actors::user(Role::Tabulator, 4),
    );

    expect($execute)->toThrow(ForbiddenException::class)
        ->and(app(SettingsReader::class)->integer(SettingKey::VerificationSlaMinutes))->toBe(45);

    assertDatabaseHas('settings', ['key' => 'verification.sla_minutes', 'value' => 45]);
});

it('reports a refusal as a forbidden problem', function (): void {
    $execute = fn (): SettingChangeData => app(UpdateSettingAction::class)->execute(
        new UpdateSettingData(SettingKey::VerificationSlaMinutes, 45),
        Actors::user(Role::Publication, 5),
    );

    $exception = Thrown::by($execute, ForbiddenException::class);

    expect($exception->problemType())->toBe(ProblemType::Forbidden)
        ->and($exception->problemType()->status())->toBe(403);
});

it('rolls the value back and drops what the reader saw meanwhile when the audit row cannot be written', function (): void {
    $reader = app(SettingsReader::class);

    instance(AuditRecorder::class, new readonly class($reader) implements AuditRecorder
    {
        public function __construct(private SettingsReader $settings) {}

        public function execute(AuditEntryData $entry): void
        {
            $this->settings->integer(SettingKey::VerificationSlaMinutes);

            throw new RuntimeException('The audit log is unavailable.');
        }
    });

    $execute = fn (): SettingChangeData => app(UpdateSettingAction::class)->execute(
        new UpdateSettingData(SettingKey::VerificationSlaMinutes, 45),
        Actors::user(Role::Admin),
    );

    expect($execute)->toThrow(RuntimeException::class, 'The audit log is unavailable.')
        ->and($reader->integer(SettingKey::VerificationSlaMinutes))->toBe(30);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
});
