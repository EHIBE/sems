<?php

declare(strict_types=1);

namespace App\Features\Settings\Filament\Ssg\Pages;

use App\Features\Settings\Enums\SettingGroup;
use App\Features\Settings\Filament\Concerns\EditsSettingGroups;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
final class PrivacyNoticePage extends Page
{
    use EditsSettingGroups;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Privacy notice';

    protected static ?string $title = 'Privacy notice';

    protected static ?string $slug = 'privacy-notice';

    /**
     * @return array<int, SettingGroup>
     */
    protected static function groups(): array
    {
        return [SettingGroup::Privacy];
    }
}
