<?php

declare(strict_types=1);

use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Filament\Ssg\Pages\TieBreakRulesPage;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages\CreateEdition;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages\EditEdition;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages\ListEditions;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\Role;
use App\Shared\Filament\PanelNavigationGroup;
use Filament\Facades\Filament;
use Filament\Schemas\Components\Section;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

it('gives every edition kind and status a label, a colour and an icon', function (): void {
    foreach (EditionKind::cases() as $kind) {
        expect($kind->getLabel())->not->toBe('')
            ->and($kind->getColor())->not->toBe('')
            ->and($kind->getIcon())->not->toBeNull();
    }

    foreach (EditionStatus::cases() as $status) {
        expect($status->getLabel())->not->toBe('')
            ->and($status->getColor())->not->toBe('')
            ->and($status->getIcon())->not->toBeNull();
    }
});

it('keeps the stored values of the kind and status enums', function (): void {
    expect(array_map(static fn (EditionKind $kind): string => $kind->value, EditionKind::cases()))->toBe(['real', 'rehearsal'])
        ->and(array_map(static fn (EditionStatus $status): string => $status->value, EditionStatus::cases()))->toBe(['draft', 'active', 'closed']);
});

it('colours the status so that active reads as success and closed as danger', function (): void {
    expect(EditionStatus::Active->getColor())->toBe('success')
        ->and(EditionStatus::Closed->getColor())->toBe('danger')
        ->and(EditionStatus::Draft->getColor())->toBe('gray')
        ->and(EditionKind::Rehearsal->getColor())->toBe('warning');
});

it('places the edition pages in the edition group in a fixed order', function (): void {
    expect(EditionResource::getNavigationGroup())->toBe(PanelNavigationGroup::Edition)
        ->and(TieBreakRulesPage::getNavigationGroup())->toBe(PanelNavigationGroup::Edition)
        ->and(EditionResource::getNavigationSort())->toBe(10)
        ->and(TieBreakRulesPage::getNavigationSort())->toBe(20);
});

it('organises the edition form into identity, dates and release sections', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(CreateEdition::class)
        ->assertOk()
        ->assertSee('Identity')
        ->assertSee('Dates')
        ->assertSee('Release')
        ->assertSee('Release delay')
        ->assertSee('minutes');
});

it('shows the kind and status of a saved edition in the identity description', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $edition = Edition::factory()->real()->closed()->createOne();

    Livewire::test(EditEdition::class, ['record' => $edition->getRouteKey()])
        ->assertSee('Real edition, closed.');
});

it('renders the kind and status as badges with their enum labels', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $edition = Edition::factory()->rehearsal()->active()->createOne();

    Livewire::test(ListEditions::class)
        ->assertCanSeeTableRecords([$edition])
        ->assertTableColumnFormattedStateSet('kind', 'Rehearsal', $edition)
        ->assertTableColumnFormattedStateSet('status', 'Active', $edition);
});

it('describes the date range under the edition name', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    Edition::factory()->createOne(['starts_on' => '2026-12-12', 'ends_on' => '2026-12-19']);

    Livewire::test(ListEditions::class)->assertSee('12 Dec 2026 to 19 Dec 2026');
});

it('shows the empty state of the edition list with a create action', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(ListEditions::class)
        ->assertSee('No editions yet')
        ->assertSee('New edition');
});

it('builds the shared edition fields as the identity, dates and release sections', function (): void {
    $headings = array_map(
        static fn (Section $section): string|Htmlable|null => $section->getHeading(),
        EditionResource::fields(),
    );

    expect($headings)->toBe(['Identity', 'Dates', 'Release']);
});

it('opens the rehearsal modal with the shared sections for the officer', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(ListEditions::class)
        ->mountAction('createRehearsal')
        ->assertActionMounted('createRehearsal');
});

it('groups the tie-break page into an always-first section and a rule order section', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    Edition::factory()->real()->active()->createOne();

    Livewire::test(TieBreakRulesPage::class)
        ->assertSee('Always first')
        ->assertSee('Tie-break order')
        ->assertSee('Total points');
});

it('shows the no edition section on the tie-break page when nothing is selected', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(TieBreakRulesPage::class)
        ->assertSee('No edition')
        ->assertSee('There is no active or selected edition.');
});
