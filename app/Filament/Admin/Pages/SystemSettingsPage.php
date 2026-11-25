<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Features\Settings\Enums\SettingGroup;
use App\Filament\Components\Concerns\EditsSettingGroups;
use App\Filament\Components\Panel\PanelNavigationGroup;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
final class SystemSettingsPage extends Page
{
    use EditsSettingGroups;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::System;

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'System settings';

    protected static ?string $title = 'System settings';

    protected static ?string $slug = 'system-settings';

    /**
     * @return array<int, SettingGroup>
     */
    protected static function groups(): array
    {
        return [SettingGroup::Thresholds, SettingGroup::Flags, SettingGroup::Telegram];
    }
}
