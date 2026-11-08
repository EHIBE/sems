<?php

declare(strict_types=1);

use App\Features\Settings\Actions\ApplySettingChangesAction;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Exceptions\InvalidSettingValueException;
use App\Features\Settings\Models\Setting;
use App\Features\Settings\Tests\Support\Actors;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;

it('applies every change at once, counts only the ones that changed and audits each of them', function (): void {
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 45]);
    $reader = app(SettingsReader::class);
    $reader->integer(SettingKey::VerificationClaimMinutes);

    $applied = app(ApplySettingChangesAction::class)->execute(
        [
            new UpdateSettingData(SettingKey::VerificationSlaMinutes, 45),
            new UpdateSettingData(SettingKey::VerificationClaimMinutes, 15),
            new UpdateSettingData(SettingKey::FlagMaintenanceBanner, true),
        ],
        Actors::user(Role::Admin, 7),
    );

    expect($applied)->toBe(2)
        ->and($reader->integer(SettingKey::VerificationClaimMinutes))->toBe(15)
        ->and($reader->boolean(SettingKey::FlagMaintenanceBanner))->toBeTrue();

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(3);
    assertDatabaseCount('audit_log', 2);
    assertDatabaseHas('audit_log', ['action' => 'settings.updated', 'actor_id' => 7, 'reason' => null]);
});

it('applies nothing and returns zero for an empty list', function (): void {
    $applied = app(ApplySettingChangesAction::class)->execute([], Actors::user(Role::Admin));

    expect($applied)->toBe(0);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseCount('audit_log', 0);
});

it('rolls back every change when a later one is invalid', function (): void {
    $execute = fn (): int => app(ApplySettingChangesAction::class)->execute(
        [
            new UpdateSettingData(SettingKey::VerificationClaimMinutes, 15),
            new UpdateSettingData(SettingKey::FlagMaintenanceBanner, true),
            new UpdateSettingData(SettingKey::VerificationSlaMinutes, -1),
        ],
        Actors::user(Role::Admin),
    );

    expect($execute)->toThrow(InvalidSettingValueException::class)
        ->and(app(SettingsReader::class)->integer(SettingKey::VerificationClaimMinutes))->toBe(10);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseCount('audit_log', 0);
});

it('refuses the whole list before any write when one key is outside the actor group', function (): void {
    $execute = fn (): int => app(ApplySettingChangesAction::class)->execute(
        [
            new UpdateSettingData(SettingKey::PrivacyNotice, 'Notice text'),
            new UpdateSettingData(SettingKey::VerificationSlaMinutes, 45),
        ],
        Actors::user(Role::Organizer, 3),
    );

    expect($execute)->toThrow(ForbiddenException::class);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
    assertDatabaseMissing('audit_log', ['action' => 'settings.updated']);
    assertDatabaseCount('audit_log', 1);
    assertDatabaseHas('audit_log', [
        'action' => 'auth.denied',
        'actor_id' => 3,
        'reason' => 'settings.update refused for verification.sla_minutes',
    ]);
});
