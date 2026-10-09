<?php

declare(strict_types=1);

use App\Features\Settings\Enums\SettingGroup;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingKey;

it('lists every setting key in exactly one group', function (): void {
    $listed = array_map(
        static fn (SettingKey $key): string => $key->value,
        array_merge(...array_map(static fn (SettingGroup $group): array => $group->keys(), SettingGroup::cases())),
    );
    $all = array_map(static fn (SettingKey $key): string => $key->value, SettingKey::cases());

    expect($listed)->toEqualCanonicalizing($all);
});

it('places each key in the documented group', function (SettingKey $key, SettingGroup $group): void {
    expect(SettingGroup::forKey($key))->toBe($group)
        ->and($group->keys())->toContain($key);
})->with([
    'queue age alert' => [SettingKey::VerificationSlaMinutes, SettingGroup::Thresholds],
    'claim expiry' => [SettingKey::VerificationClaimMinutes, SettingGroup::Thresholds],
    'edit window' => [SettingKey::SubmissionsEditWindowMinutes, SettingGroup::Thresholds],
    'idle timeout' => [SettingKey::AccountsIdleTimeoutMinutes, SettingGroup::Thresholds],
    'failed jobs threshold' => [SettingKey::HealthFailedJobsThreshold, SettingGroup::Thresholds],
    'release lag alert' => [SettingKey::HealthReleaseLagMinutes, SettingGroup::Thresholds],
    'scheduler stale alert' => [SettingKey::HealthSchedulerStaleMinutes, SettingGroup::Thresholds],
    'realtime notifications flag' => [SettingKey::FlagReverbNotifications, SettingGroup::Flags],
    'database notifications flag' => [SettingKey::FlagDatabaseNotifications, SettingGroup::Flags],
    'rehearsal visibility flag' => [SettingKey::FlagRehearsalVisible, SettingGroup::Flags],
    'maintenance banner flag' => [SettingKey::FlagMaintenanceBanner, SettingGroup::Flags],
    'maintenance banner text' => [SettingKey::MaintenanceBannerText, SettingGroup::Flags],
    'frequent backups flag' => [SettingKey::FlagFrequentBackups, SettingGroup::Flags],
    'privacy notice' => [SettingKey::PrivacyNotice, SettingGroup::Privacy],
]);

it('names the roles that may edit each group', function (SettingGroup $group, array $roles): void {
    expect($group->editors())->toBe($roles);
})->with([
    'thresholds' => [SettingGroup::Thresholds, [Role::JpgAdmin]],
    'flags' => [SettingGroup::Flags, [Role::JpgAdmin]],
    'privacy' => [SettingGroup::Privacy, [Role::SsgOfficer, Role::JpgAdmin]],
]);

it('gives every group a label and a description for the settings pages', function (SettingGroup $group): void {
    expect($group->label())->not->toBe('')
        ->and($group->description())->not->toBe('');
})->with(SettingGroup::cases());
