<?php

declare(strict_types=1);

use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\PlainText;
use App\Features\Editions\Tests\Support\Users;
use App\Filament\Admin\Widgets\EditionOverviewWidget as AdminEditionOverviewWidget;
use App\Filament\Organizer\Widgets\EditionOverviewWidget as OrganizerEditionOverviewWidget;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('registers one overview widget with each of the admin and organizer panels', function (): void {
    expect(Filament::getPanel('admin')->getWidgets())->toContain(AdminEditionOverviewWidget::class)
        ->and(Filament::getPanel('organizer')->getWidgets())->toContain(OrganizerEditionOverviewWidget::class)
        ->and(Filament::getPanel('tabulator')->getWidgets())->not->toContain(AdminEditionOverviewWidget::class)
        ->and(Filament::getPanel('publication')->getWidgets())->not->toContain(OrganizerEditionOverviewWidget::class);
});

it('is visible to the roles that may view editions and never to a volunteer', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(Users::with(Role::Admin));
    $admin = AdminEditionOverviewWidget::canView();
    actingAs(Users::with(Role::Volunteer));
    $adminVolunteer = AdminEditionOverviewWidget::canView();

    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));
    $organizer = OrganizerEditionOverviewWidget::canView();
    actingAs(Users::with(Role::Volunteer));
    $organizerVolunteer = OrganizerEditionOverviewWidget::canView();

    expect($admin)->toBeTrue()
        ->and($organizer)->toBeTrue()
        ->and($adminVolunteer)->toBeFalse()
        ->and($organizerVolunteer)->toBeFalse();
});

it('shows nothing of an edition to a volunteer even when the component is forced', function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Volunteer));
    Edition::factory()->real()->active()->createOne(['name' => 'Intramurals 2026']);

    $text = PlainText::of(Livewire::test(OrganizerEditionOverviewWidget::class)->html());

    expect($text)->not->toContain('Intramurals 2026');
});

it('shows the current edition with its status, type, dates and release delay on one line', function (string $widget, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    actingAs(Users::with($role));
    Edition::factory()->real()->active()->createOne([
        'name' => 'Intramurals 2026',
        'year' => 2026,
        'starts_on' => '2026-12-12',
        'ends_on' => '2026-12-19',
        'release_delay_minutes' => 90,
    ]);

    $html = Livewire::test($widget)->assertOk()->html();
    $text = PlainText::of($html);

    expect($text)->toContain('Current edition')
        ->and($text)->not->toContain('(Rehearsal)')
        ->and($text)->toContain('Edition Intramurals 2026')
        ->and($text)->toContain('Status Active')
        ->and($text)->toContain('Type Real')
        ->and($text)->toContain('12 Dec to 19 Dec 2026')
        ->and($text)->toContain('Release delay 90 min')
        ->and($text)->toContain('Rehearsal edition None')
        ->and(substr_count($html, 'fi-wi-stats-overview-stat'))->toBe(0);
})->with([
    'admin' => [AdminEditionOverviewWidget::class, 'admin', Role::Admin],
    'organizer' => [OrganizerEditionOverviewWidget::class, 'organizer', Role::Organizer],
]);

it('shows a rehearsal edition without a heading suffix', function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));
    Edition::factory()->rehearsal()->active()->createOne(['name' => 'Training run']);

    $text = PlainText::of(Livewire::test(OrganizerEditionOverviewWidget::class)->html());

    expect($text)->toContain('Current edition')
        ->and($text)->not->toContain('(Rehearsal)')
        ->and($text)->not->toContain('Rehearsal edition. ')
        ->and($text)->toContain('Edition Training run')
        ->and($text)->toContain('Type Rehearsal')
        ->and($text)->toContain('Rehearsal edition Exists');
});

it('says so when no edition can be resolved and still reports the rehearsal edition', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(Users::with(Role::Admin));
    Edition::factory()->real()->draft()->createOne();
    Edition::factory()->rehearsal()->closed()->createOne();

    $text = PlainText::of(Livewire::test(AdminEditionOverviewWidget::class)->html());

    expect($text)->toContain('Current edition None')
        ->and($text)->toContain('Create and activate an edition first')
        ->and($text)->toContain('Rehearsal edition Exists');
});

it('shows the empty state when there is no edition at all', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(Users::with(Role::Admin));

    $text = PlainText::of(Livewire::test(AdminEditionOverviewWidget::class)->html());

    expect($text)->toContain('Current edition None')
        ->and($text)->toContain('Rehearsal edition None')
        ->and($text)->toContain('Create one to train with fake data');
});

it('links the edition name to the edition list in the organizer panel only', function (): void {
    Edition::factory()->real()->active()->createOne();

    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));
    $ssg = Livewire::test(OrganizerEditionOverviewWidget::class)->html();

    Filament::setCurrentPanel('admin');
    actingAs(Users::with(Role::Admin));
    $adminUser = Livewire::test(AdminEditionOverviewWidget::class)->html();

    expect($ssg)->toContain('/organizer/editions')
        ->and($adminUser)->not->toContain('/editions');
});

it('does not poll', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(Users::with(Role::Admin));
    Edition::factory()->real()->active()->createOne();

    expect(Livewire::test(AdminEditionOverviewWidget::class)->html())->not->toContain('wire:poll');
});

it('encodes an edition name that contains markup', function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(Users::with(Role::Admin));
    Edition::factory()->real()->active()->createOne(['name' => '<script>alert(1)</script>']);

    Livewire::test(AdminEditionOverviewWidget::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});
