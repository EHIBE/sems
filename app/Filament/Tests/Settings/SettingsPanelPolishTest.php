<?php

declare(strict_types=1);

use App\Features\Settings\Tests\Support\Users;
use App\Filament\Admin\Pages\SystemSettingsPage;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Organizer\Pages\PrivacyNoticePage;
use App\Shared\Authorization\Role;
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
    Filament::setCurrentPanel('admin');
    actingAs(Users::with(Role::Admin));

    Livewire::test(SystemSettingsPage::class)
        ->assertSee('Timeouts and thresholds')
        ->assertSee('Feature flags')
        ->assertSee('minutes')
        ->assertSee('jobs');
});

it('keeps the privacy notice editable by the organizer in its own section', function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));

    Livewire::test(PrivacyNoticePage::class)
        ->assertSee('Privacy notice')
        ->assertSee('Write the notice people see before they sign in.');
});
