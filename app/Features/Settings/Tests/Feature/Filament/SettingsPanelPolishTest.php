<?php

declare(strict_types=1);

use App\Features\Settings\Filament\Jpg\Pages\SystemSettingsPage;
use App\Features\Settings\Filament\Ssg\Pages\PrivacyNoticePage;
use App\Features\Settings\Tests\Support\Users;
use App\Shared\Authorization\Role;
use App\Shared\Filament\PanelNavigationGroup;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('places both settings pages in the system group with their own sort', function (): void {
    expect(SystemSettingsPage::getNavigationGroup())->toBe(PanelNavigationGroup::System)
        ->and(PrivacyNoticePage::getNavigationGroup())->toBe(PanelNavigationGroup::System)
        ->and(SystemSettingsPage::getNavigationSort())->toBe(10)
        ->and(PrivacyNoticePage::getNavigationSort())->toBe(20);
});

it('shows the thresholds with a minutes suffix and the flags in their own section', function (): void {
    Filament::setCurrentPanel('jpg');
    actingAs(Users::with(Role::JpgAdmin));

    Livewire::test(SystemSettingsPage::class)
        ->assertSee('Timeouts and thresholds')
        ->assertSee('Feature flags')
        ->assertSee('minutes')
        ->assertSee('jobs');
});

it('keeps the privacy notice editable by the ssg officer in its own section', function (): void {
    Filament::setCurrentPanel('ssg');
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(PrivacyNoticePage::class)
        ->assertSee('Privacy notice')
        ->assertSee('Write the notice people see before they sign in.');
});
