<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Settings\Models\Setting;
use App\Shared\Settings\SettingKey;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

final class BrandingTextSeeder extends Seeder
{
    public const array VALUES = [
        'branding.organisation.name' => 'Notre Dame of Dadiangas University',
        'branding.organisation.short_name' => 'NDDU',
        'branding.organisation.location' => 'General Santos City',
        'branding.public.title' => 'NDDU Intramurals',
        'branding.panel.admin.label' => 'JPG',
        'branding.panel.admin.name' => 'Junior Programmers Group',
        'branding.panel.admin.description' => 'Accounts, settings and system health.',
        'branding.panel.admin.accent' => '#6E0201',
        'branding.panel.admin.accent_ink' => '#6E0201',
        'branding.panel.admin.accent_dark_ink' => '#EC7A7A',
        'branding.panel.admin.accent_dark_tint' => '#EC7A7A',
        'branding.panel.organizer.label' => 'SSG',
        'branding.panel.organizer.name' => 'Supreme Student Government',
        'branding.panel.organizer.description' => 'Events, points and schedules.',
        'branding.panel.organizer.accent' => '#FFC000',
        'branding.panel.organizer.accent_ink' => '#8A5A0B',
        'branding.panel.organizer.accent_dark_ink' => '#F3F1EA',
        'branding.panel.organizer.accent_dark_tint' => '#FFC000',
        'branding.panel.tabulator.label' => 'COA',
        'branding.panel.tabulator.name' => 'Commission on Audit',
        'branding.panel.tabulator.description' => 'Verify, correct and lock results, and manage volunteers.',
        'branding.panel.tabulator.accent' => '#243E64',
        'branding.panel.tabulator.accent_ink' => '#243E64',
        'branding.panel.tabulator.accent_dark_ink' => '#7FA6DB',
        'branding.panel.tabulator.accent_dark_tint' => '#7FA6DB',
        'branding.panel.publication.label' => 'TVP',
        'branding.panel.publication.name' => 'The Voice Publication',
        'branding.panel.publication.description' => 'Verified results and release times.',
        'branding.panel.publication.accent' => '#63041C',
        'branding.panel.publication.accent_ink' => '#63041C',
        'branding.panel.publication.accent_dark_ink' => '#EA8299',
        'branding.panel.publication.accent_dark_tint' => '#EA8299',
        'branding.role.super_admin.label' => 'Super administrator',
        'branding.role.admin.label' => 'JPG administrator',
        'branding.role.organizer.label' => 'SSG officer',
        'branding.role.tabulator.label' => 'COA member',
        'branding.role.publication.label' => 'TVP staff',
        'branding.role.volunteer.label' => 'Volunteer',
    ];

    public function run(): void
    {
        $now = Carbon::now();
        $rows = [];

        foreach (self::VALUES as $key => $value) {
            $rows[] = [
                'edition_id' => null,
                'key' => SettingKey::from($key)->value,
                'value' => json_encode($value, JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        Setting::query()->insertOrIgnore($rows);
    }
}
