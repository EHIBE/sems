<?php

declare(strict_types=1);

namespace App\Shared\Settings;

enum SettingKey: string
{
    case VerificationSlaMinutes = 'verification.sla_minutes';
    case VerificationClaimMinutes = 'verification.claim_minutes';
    case SubmissionsEditWindowMinutes = 'submissions.edit_window_minutes';
    case AccountsIdleTimeoutMinutes = 'accounts.idle_timeout_minutes';
    case HealthFailedJobsThreshold = 'health.failed_jobs_threshold';
    case HealthReleaseLagMinutes = 'health.release_lag_minutes';
    case HealthSchedulerStaleMinutes = 'health.scheduler_stale_minutes';
    case FlagReverbNotifications = 'flags.notifications.reverb';
    case FlagDatabaseNotifications = 'flags.notifications.database';
    case FlagTelegramNotifications = 'flags.notifications.telegram';
    case FlagRehearsalVisible = 'flags.rehearsal_visible';
    case FlagMaintenanceBanner = 'flags.maintenance_banner';
    case FlagFrequentBackups = 'flags.backup.frequent';
    case PrivacyNotice = 'privacy.notice';
    case PublicCategoryFilter = 'public.category_filter';
    case MaintenanceBannerText = 'maintenance.banner_text';
    case TelegramChatOrganizer = 'telegram.chat.organizer';
    case TelegramChatTabulator = 'telegram.chat.tabulator';
    case TelegramChatPublication = 'telegram.chat.publication';
    case TelegramChatAdmin = 'telegram.chat.admin';
    case BrandingOrganisationName = 'branding.organisation.name';
    case BrandingOrganisationShortName = 'branding.organisation.short_name';
    case BrandingOrganisationLogo = 'branding.organisation.logo';
    case BrandingOrganisationLocation = 'branding.organisation.location';
    case BrandingPublicTitle = 'branding.public.title';
    case BrandingPublicLogo = 'branding.public.logo';
    case BrandingAdminLabel = 'branding.panel.admin.label';
    case BrandingAdminName = 'branding.panel.admin.name';
    case BrandingAdminDescription = 'branding.panel.admin.description';
    case BrandingAdminLogo = 'branding.panel.admin.logo';
    case BrandingAdminAccent = 'branding.panel.admin.accent';
    case BrandingAdminAccentInk = 'branding.panel.admin.accent_ink';
    case BrandingAdminAccentDarkInk = 'branding.panel.admin.accent_dark_ink';
    case BrandingAdminAccentDarkTint = 'branding.panel.admin.accent_dark_tint';
    case BrandingOrganizerLabel = 'branding.panel.organizer.label';
    case BrandingOrganizerName = 'branding.panel.organizer.name';
    case BrandingOrganizerDescription = 'branding.panel.organizer.description';
    case BrandingOrganizerLogo = 'branding.panel.organizer.logo';
    case BrandingOrganizerAccent = 'branding.panel.organizer.accent';
    case BrandingOrganizerAccentInk = 'branding.panel.organizer.accent_ink';
    case BrandingOrganizerAccentDarkInk = 'branding.panel.organizer.accent_dark_ink';
    case BrandingOrganizerAccentDarkTint = 'branding.panel.organizer.accent_dark_tint';
    case BrandingTabulatorLabel = 'branding.panel.tabulator.label';
    case BrandingTabulatorName = 'branding.panel.tabulator.name';
    case BrandingTabulatorDescription = 'branding.panel.tabulator.description';
    case BrandingTabulatorLogo = 'branding.panel.tabulator.logo';
    case BrandingTabulatorAccent = 'branding.panel.tabulator.accent';
    case BrandingTabulatorAccentInk = 'branding.panel.tabulator.accent_ink';
    case BrandingTabulatorAccentDarkInk = 'branding.panel.tabulator.accent_dark_ink';
    case BrandingTabulatorAccentDarkTint = 'branding.panel.tabulator.accent_dark_tint';
    case BrandingPublicationLabel = 'branding.panel.publication.label';
    case BrandingPublicationName = 'branding.panel.publication.name';
    case BrandingPublicationDescription = 'branding.panel.publication.description';
    case BrandingPublicationLogo = 'branding.panel.publication.logo';
    case BrandingPublicationAccent = 'branding.panel.publication.accent';
    case BrandingPublicationAccentInk = 'branding.panel.publication.accent_ink';
    case BrandingPublicationAccentDarkInk = 'branding.panel.publication.accent_dark_ink';
    case BrandingPublicationAccentDarkTint = 'branding.panel.publication.accent_dark_tint';
    case BrandingRoleSuperAdmin = 'branding.role.super_admin.label';
    case BrandingRoleAdmin = 'branding.role.admin.label';
    case BrandingRoleOrganizer = 'branding.role.organizer.label';
    case BrandingRoleTabulator = 'branding.role.tabulator.label';
    case BrandingRolePublication = 'branding.role.publication.label';
    case BrandingRoleVolunteer = 'branding.role.volunteer.label';

    public const int MAX_TEXT_LENGTH = 5000;

    public const string TELEGRAM_CHAT_PATTERN = '/\A(-?[1-9][0-9]{0,15})?\z/';

    private const string BRANDING_PREFIX = 'branding.';

    private const string TELEGRAM_CHAT_PREFIX = 'telegram.chat.';

    private const array BRANDING = [
        'branding.organisation.name' => [SettingType::String, 'Host organisation', 'Organisation name', 120],
        'branding.organisation.short_name' => [SettingType::String, 'Host', 'Organisation short name', 20],
        'branding.organisation.logo' => [SettingType::Image, '', 'Organisation logo', 0],
        'branding.organisation.location' => [SettingType::String, '', 'Organisation location', 80],
        'branding.public.title' => [SettingType::String, 'Standings', 'Public page title', 80],
        'branding.public.logo' => [SettingType::Image, '', 'Public page logo', 0],
        'branding.panel.admin.label' => [SettingType::String, 'Admin', 'Short label', 20],
        'branding.panel.admin.name' => [SettingType::String, 'Administrators', 'Organisation name', 120],
        'branding.panel.admin.description' => [SettingType::String, 'Accounts, settings and system health.', 'Description', 160],
        'branding.panel.admin.logo' => [SettingType::Image, '', 'Logo', 0],
        'branding.panel.admin.accent' => [SettingType::Colour, '#6E0201', 'Accent', 7],
        'branding.panel.admin.accent_ink' => [SettingType::Colour, '#6E0201', 'Accent text', 7],
        'branding.panel.admin.accent_dark_ink' => [SettingType::Colour, '#EC7A7A', 'Accent text in dark mode', 7],
        'branding.panel.admin.accent_dark_tint' => [SettingType::Colour, '#EC7A7A', 'Accent tint in dark mode', 7],
        'branding.panel.organizer.label' => [SettingType::String, 'Organizer', 'Short label', 20],
        'branding.panel.organizer.name' => [SettingType::String, 'Organizing committee', 'Organisation name', 120],
        'branding.panel.organizer.description' => [SettingType::String, 'Events, points and schedules.', 'Description', 160],
        'branding.panel.organizer.logo' => [SettingType::Image, '', 'Logo', 0],
        'branding.panel.organizer.accent' => [SettingType::Colour, '#FFC000', 'Accent', 7],
        'branding.panel.organizer.accent_ink' => [SettingType::Colour, '#8A5A0B', 'Accent text', 7],
        'branding.panel.organizer.accent_dark_ink' => [SettingType::Colour, '#F3F1EA', 'Accent text in dark mode', 7],
        'branding.panel.organizer.accent_dark_tint' => [SettingType::Colour, '#FFC000', 'Accent tint in dark mode', 7],
        'branding.panel.tabulator.label' => [SettingType::String, 'Tabulator', 'Short label', 20],
        'branding.panel.tabulator.name' => [SettingType::String, 'Tabulation committee', 'Organisation name', 120],
        'branding.panel.tabulator.description' => [SettingType::String, 'Verify, correct and lock results, and manage volunteers.', 'Description', 160],
        'branding.panel.tabulator.logo' => [SettingType::Image, '', 'Logo', 0],
        'branding.panel.tabulator.accent' => [SettingType::Colour, '#243E64', 'Accent', 7],
        'branding.panel.tabulator.accent_ink' => [SettingType::Colour, '#243E64', 'Accent text', 7],
        'branding.panel.tabulator.accent_dark_ink' => [SettingType::Colour, '#7FA6DB', 'Accent text in dark mode', 7],
        'branding.panel.tabulator.accent_dark_tint' => [SettingType::Colour, '#7FA6DB', 'Accent tint in dark mode', 7],
        'branding.panel.publication.label' => [SettingType::String, 'Publication', 'Short label', 20],
        'branding.panel.publication.name' => [SettingType::String, 'Publication team', 'Organisation name', 120],
        'branding.panel.publication.description' => [SettingType::String, 'Verified results and release times.', 'Description', 160],
        'branding.panel.publication.logo' => [SettingType::Image, '', 'Logo', 0],
        'branding.panel.publication.accent' => [SettingType::Colour, '#63041C', 'Accent', 7],
        'branding.panel.publication.accent_ink' => [SettingType::Colour, '#63041C', 'Accent text', 7],
        'branding.panel.publication.accent_dark_ink' => [SettingType::Colour, '#EA8299', 'Accent text in dark mode', 7],
        'branding.panel.publication.accent_dark_tint' => [SettingType::Colour, '#EA8299', 'Accent tint in dark mode', 7],
        'branding.role.super_admin.label' => [SettingType::String, 'Super administrator', 'Super administrator', 60],
        'branding.role.admin.label' => [SettingType::String, 'Administrator', 'Administrator', 60],
        'branding.role.organizer.label' => [SettingType::String, 'Organizer', 'Organizer', 60],
        'branding.role.tabulator.label' => [SettingType::String, 'Tabulator', 'Tabulator', 60],
        'branding.role.publication.label' => [SettingType::String, 'Publication staff', 'Publication staff', 60],
        'branding.role.volunteer.label' => [SettingType::String, 'Volunteer', 'Volunteer', 60],
    ];

    public static function panel(string $panel, string $field): self
    {
        return self::from(self::BRANDING_PREFIX.'panel.'.$panel.'.'.$field);
    }

    public static function roleLabel(string $role): self
    {
        return self::from(self::BRANDING_PREFIX.'role.'.$role.'.label');
    }

    public static function telegramChat(string $role): ?self
    {
        return self::tryFrom(self::TELEGRAM_CHAT_PREFIX.$role);
    }

    public function isTelegramChat(): bool
    {
        return str_starts_with($this->value, self::TELEGRAM_CHAT_PREFIX);
    }

    public function isBranding(): bool
    {
        return str_starts_with($this->value, self::BRANDING_PREFIX);
    }

    public function type(): SettingType
    {
        $entry = $this->brandingEntry();

        if ($entry !== null) {
            return $entry[0];
        }

        return match ($this) {
            self::VerificationSlaMinutes,
            self::VerificationClaimMinutes,
            self::SubmissionsEditWindowMinutes,
            self::AccountsIdleTimeoutMinutes,
            self::HealthFailedJobsThreshold,
            self::HealthReleaseLagMinutes,
            self::HealthSchedulerStaleMinutes => SettingType::Integer,
            self::FlagReverbNotifications,
            self::FlagDatabaseNotifications,
            self::FlagTelegramNotifications,
            self::FlagRehearsalVisible,
            self::FlagMaintenanceBanner,
            self::FlagFrequentBackups,
            self::PublicCategoryFilter => SettingType::Boolean,
            default => SettingType::String,
        };
    }

    public function defaultValue(): int|bool|string
    {
        $entry = $this->brandingEntry();

        if ($entry !== null) {
            return $entry[1];
        }

        return match ($this) {
            self::VerificationSlaMinutes => 30,
            self::VerificationClaimMinutes => 10,
            self::SubmissionsEditWindowMinutes => 10,
            self::AccountsIdleTimeoutMinutes => 120,
            self::HealthFailedJobsThreshold => 1,
            self::HealthReleaseLagMinutes => 5,
            self::HealthSchedulerStaleMinutes => 3,
            self::FlagReverbNotifications,
            self::FlagDatabaseNotifications,
            self::FlagRehearsalVisible => true,
            self::FlagTelegramNotifications,
            self::FlagMaintenanceBanner,
            self::FlagFrequentBackups,
            self::PublicCategoryFilter => false,
            default => '',
        };
    }

    public function maxLength(): int
    {
        $entry = $this->brandingEntry();

        if ($entry !== null) {
            return $entry[3];
        }

        return self::MAX_TEXT_LENGTH;
    }

    public function label(): string
    {
        $entry = $this->brandingEntry();

        if ($entry !== null) {
            return $entry[2];
        }

        return match ($this) {
            self::VerificationSlaMinutes => 'Queue age alert (minutes)',
            self::VerificationClaimMinutes => 'Review claim expiry (minutes)',
            self::SubmissionsEditWindowMinutes => 'Volunteer edit window (minutes)',
            self::AccountsIdleTimeoutMinutes => 'Panel idle timeout (minutes)',
            self::HealthFailedJobsThreshold => 'Failed jobs alert threshold',
            self::HealthReleaseLagMinutes => 'Release lag alert (minutes)',
            self::HealthSchedulerStaleMinutes => 'Scheduler stale alert (minutes)',
            self::FlagReverbNotifications => 'Realtime notifications',
            self::FlagDatabaseNotifications => 'Database notifications',
            self::FlagRehearsalVisible => 'Show rehearsal editions',
            self::FlagMaintenanceBanner => 'Maintenance banner',
            self::FlagFrequentBackups => 'Backup every 15 minutes',
            self::FlagTelegramNotifications => 'Telegram notifications',
            self::PrivacyNotice => 'Privacy notice',
            self::PublicCategoryFilter => 'Show the category filter on the public page',
            self::TelegramChatOrganizer => 'Organizer group chat id',
            self::TelegramChatTabulator => 'Tabulator group chat id',
            self::TelegramChatPublication => 'Publication group chat id',
            self::TelegramChatAdmin => 'Admin group chat id',
            default => 'Maintenance banner text',
        };
    }

    /**
     * @return array{SettingType, string, string, int}|null
     */
    private function brandingEntry(): ?array
    {
        return self::BRANDING[$this->value] ?? null;
    }
}
