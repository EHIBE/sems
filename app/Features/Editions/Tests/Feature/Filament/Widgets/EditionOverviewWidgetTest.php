<?php

declare(strict_types=1);

use App\Features\Editions\Filament\Jpg\Widgets\EditionOverviewWidget as JpgEditionOverviewWidget;
use App\Features\Editions\Filament\Ssg\Widgets\EditionOverviewWidget as SsgEditionOverviewWidget;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\PlainText;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('registers one overview widget with each of the jpg and ssg panels', function (): void {
    expect(Filament::getPanel('jpg')->getWidgets())->toContain(JpgEditionOverviewWidget::class)
        ->and(Filament::getPanel('ssg')->getWidgets())->toContain(SsgEditionOverviewWidget::class)
        ->and(Filament::getPanel('coa')->getWidgets())->not->toContain(JpgEditionOverviewWidget::class)
        ->and(Filament::getPanel('tvp')->getWidgets())->not->toContain(SsgEditionOverviewWidget::class);
});

it('is visible to the roles that may view editions and never to a volunteer', function (): void {
    Filament::setCurrentPanel('jpg');
    actingAs(Users::with(Role::JpgAdmin));
    $jpgAdmin = JpgEditionOverviewWidget::canView();
    actingAs(Users::with(Role::Volunteer));
    $jpgVolunteer = JpgEditionOverviewWidget::canView();

    Filament::setCurrentPanel('ssg');
    actingAs(Users::with(Role::SsgOfficer));
    $ssgOfficer = SsgEditionOverviewWidget::canView();
    actingAs(Users::with(Role::Volunteer));
    $ssgVolunteer = SsgEditionOverviewWidget::canView();

    expect($jpgAdmin)->toBeTrue()
        ->and($ssgOfficer)->toBeTrue()
        ->and($jpgVolunteer)->toBeFalse()
        ->and($ssgVolunteer)->toBeFalse();
});

it('shows nothing of an edition to a volunteer even when the component is forced', function (): void {
    Filament::setCurrentPanel('ssg');
    actingAs(Users::with(Role::Volunteer));
    Edition::factory()->real()->active()->createOne(['name' => 'Intramurals 2026']);

    $text = PlainText::of(Livewire::test(SsgEditionOverviewWidget::class)->html());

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
    'jpg' => [JpgEditionOverviewWidget::class, 'jpg', Role::JpgAdmin],
    'ssg' => [SsgEditionOverviewWidget::class, 'ssg', Role::SsgOfficer],
]);

it('shows a rehearsal edition without a heading suffix', function (): void {
    Filament::setCurrentPanel('ssg');
    actingAs(Users::with(Role::SsgOfficer));
    Edition::factory()->rehearsal()->active()->createOne(['name' => 'Training run']);

    $text = PlainText::of(Livewire::test(SsgEditionOverviewWidget::class)->html());

    expect($text)->toContain('Current edition')
        ->and($text)->not->toContain('(Rehearsal)')
        ->and($text)->not->toContain('Rehearsal edition. ')
        ->and($text)->toContain('Edition Training run')
        ->and($text)->toContain('Type Rehearsal')
        ->and($text)->toContain('Rehearsal edition Exists');
});

it('says so when no edition can be resolved and still reports the rehearsal edition', function (): void {
    Filament::setCurrentPanel('jpg');
    actingAs(Users::with(Role::JpgAdmin));
    Edition::factory()->real()->draft()->createOne();
    Edition::factory()->rehearsal()->closed()->createOne();

    $text = PlainText::of(Livewire::test(JpgEditionOverviewWidget::class)->html());

    expect($text)->toContain('Current edition None')
        ->and($text)->toContain('Create and activate an edition first')
        ->and($text)->toContain('Rehearsal edition Exists');
});

it('shows the empty state when there is no edition at all', function (): void {
    Filament::setCurrentPanel('jpg');
    actingAs(Users::with(Role::JpgAdmin));

    $text = PlainText::of(Livewire::test(JpgEditionOverviewWidget::class)->html());

    expect($text)->toContain('Current edition None')
        ->and($text)->toContain('Rehearsal edition None')
        ->and($text)->toContain('Create one to train with fake data');
});

it('links the edition name to the edition list in the ssg panel only', function (): void {
    Edition::factory()->real()->active()->createOne();

    Filament::setCurrentPanel('ssg');
    actingAs(Users::with(Role::SsgOfficer));
    $ssg = Livewire::test(SsgEditionOverviewWidget::class)->html();

    Filament::setCurrentPanel('jpg');
    actingAs(Users::with(Role::JpgAdmin));
    $jpg = Livewire::test(JpgEditionOverviewWidget::class)->html();

    expect($ssg)->toContain('/ssg/editions')
        ->and($jpg)->not->toContain('/editions');
});

it('does not poll', function (): void {
    Filament::setCurrentPanel('jpg');
    actingAs(Users::with(Role::JpgAdmin));
    Edition::factory()->real()->active()->createOne();

    expect(Livewire::test(JpgEditionOverviewWidget::class)->html())->not->toContain('wire:poll');
});

it('encodes an edition name that contains markup', function (): void {
    Filament::setCurrentPanel('jpg');
    actingAs(Users::with(Role::JpgAdmin));
    Edition::factory()->real()->active()->createOne(['name' => '<script>alert(1)</script>']);

    Livewire::test(JpgEditionOverviewWidget::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});
