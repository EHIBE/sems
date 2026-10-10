<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages\CreateCategory;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages\ListCategories;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\CreateDepartment;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\EditDepartment;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\ListDepartments;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\CreateVenue;
use App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages\ListVenues;
use App\Features\Directory\Models\Department;
use App\Features\Directory\Tests\Support\TableColumns;
use App\Shared\Filament\PanelNavigationGroup;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
    actingAs(User::factory()->ssgOfficer()->create());
});

it('places the three directory resources in the directory group in a fixed order', function (): void {
    expect(DepartmentResource::getNavigationGroup())->toBe(PanelNavigationGroup::Directory)
        ->and(CategoryResource::getNavigationGroup())->toBe(PanelNavigationGroup::Directory)
        ->and(VenueResource::getNavigationGroup())->toBe(PanelNavigationGroup::Directory)
        ->and(DepartmentResource::getNavigationSort())->toBe(10)
        ->and(CategoryResource::getNavigationSort())->toBe(20)
        ->and(VenueResource::getNavigationSort())->toBe(30);
});

it('splits the department form into an identity section and a colours section', function (): void {
    Livewire::test(CreateDepartment::class)
        ->assertOk()
        ->assertSee('Identity')
        ->assertSee('Colours')
        ->assertSee('Fill colour')
        ->assertSee('Text colour on the fill')
        ->assertSee('Outline colour')
        ->assertSee('Team name');
});

it('previews the department colours as a swatch while the pickers are filled', function (): void {
    $component = Livewire::test(CreateDepartment::class)
        ->fillForm(['code' => 'CEAT', 'color_fill' => '#C8102E', 'color_text' => '#FFFFFF', 'color_outline' => '#111111']);

    $component->assertSeeHtml('background:#C8102E;color:#FFFFFF;border:2px solid #111111')
        ->assertSee('CEAT');
});

it('falls back to the fill as the outline of the swatch when no outline is set', function (): void {
    Livewire::test(CreateDepartment::class)
        ->fillForm(['code' => 'BC', 'color_fill' => '#C8102E', 'color_text' => '#FFFFFF', 'color_outline' => null])
        ->assertSeeHtml('background:#C8102E;color:#FFFFFF;border:2px solid #C8102E');
});

it('shows no swatch for a colour that is not a six digit hex value', function (): void {
    Livewire::test(CreateDepartment::class)
        ->fillForm(['code' => 'BC', 'color_fill' => 'red;background:url(x)', 'color_text' => '#FFFFFF'])
        ->assertDontSeeHtml('border-radius:9999px');
});

it('encodes the code in the swatch', function (): void {
    Livewire::test(CreateDepartment::class)
        ->fillForm(['code' => '<b>x</b>', 'color_fill' => '#C8102E', 'color_text' => '#FFFFFF'])
        ->assertDontSeeHtml('<b>x</b>');
});

it('shows the swatch of a saved department on the edit form', function (): void {
    $department = Department::factory()->create(['color_fill' => '#0B5D33', 'color_text' => '#FFFFFF', 'color_outline' => null]);

    Livewire::test(EditDepartment::class, ['record' => $department->id])
        ->assertSeeHtml('background:#0B5D33;color:#FFFFFF');
});

it('describes the department team under the name and hides the team column by default', function (): void {
    $department = Department::factory()->create(['team_name' => 'Falcons']);

    $component = Livewire::test(ListDepartments::class)->assertCanSeeTableRecords([$department]);
    $columns = TableColumns::of($component->instance());

    $component->assertSee('Team: Falcons');

    expect($columns['team_name']->isToggledHiddenByDefault())->toBeTrue()
        ->and($columns['color_text']->isToggleable())->toBeTrue();
});

it('shows a useful empty state with a create action on each directory list', function (string $page, string $heading, string $action): void {
    Livewire::test($page)
        ->assertSee($heading)
        ->assertSee($action);
})->with([
    'departments' => [ListDepartments::class, 'No departments yet', 'New department'],
    'categories' => [ListCategories::class, 'No categories yet', 'New category'],
    'venues' => [ListVenues::class, 'No venues yet', 'New venue'],
]);

it('organises the category and venue forms into titled sections', function (): void {
    Livewire::test(CreateCategory::class)
        ->assertSee('Identity')
        ->assertSee('Display')
        ->assertSee('Sort order');

    Livewire::test(CreateVenue::class)
        ->assertSee('Venue')
        ->assertSee('Notes');
});
