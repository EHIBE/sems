<?php

declare(strict_types=1);

use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Editions\Filament\Ssg\Pages\OverallScoringPage;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\EditionCategoryWeight;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Database\Factories\CategoryFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Filament\Facades\Filament;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

/**
 * @return array{edition: Edition, sports: int, academic: int}
 */
function overallScoringPageScene(): array
{
    $edition = EditionFactory::new()->active()->createOne(['name' => 'Intramurals 2026']);
    $sports = CategoryFactory::new()->createOne(['name' => 'Sports'])->id;
    $academic = CategoryFactory::new()->createOne(['name' => 'Academic'])->id;

    EventFactory::new()->forEdition($edition->id)->inCategory($sports)->createOne();

    return ['edition' => $edition, 'sports' => $sports, 'academic' => $academic];
}

it('opens for the SSG officer with accumulated points chosen by default', function (): void {
    overallScoringPageScene();
    actingAs(Users::with(Role::SsgOfficer));

    get('/ssg/overall-scoring')
        ->assertOk()
        ->assertSee('Overall scoring')
        ->assertSee('Edition: Intramurals 2026')
        ->assertSee('Accumulated points')
        ->assertSee('Percentage-based');

    expect(Livewire::test(OverallScoringPage::class)->get('data.method'))->toBe('accumulated');
});

it('answers a role from another panel with 403 at the SSG panel door', function (Role $role): void {
    actingAs(Users::with($role));
    get('/ssg/overall-scoring')->assertForbidden();
})->with([Role::JpgAdmin, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('lets only the SSG officer update the overall scoring from the page', function (Role $role, bool $allowed): void {
    actingAs(Users::with($role));

    expect(OverallScoringPage::canUpdate())->toBe($allowed);
})->with([
    'ssg_officer' => [Role::SsgOfficer, true],
    'jpg_admin' => [Role::JpgAdmin, false],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('saves percentage-based scoring with its weights and audits it', function (): void {
    $scene = overallScoringPageScene();
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(OverallScoringPage::class)
        ->fillForm([
            'method' => 'percentage',
            'weights' => [
                ['category_id' => $scene['sports'], 'weight' => '75'],
                ['category_id' => $scene['academic'], 'weight' => '25.00'],
            ],
        ])
        ->assertSee('Total: 100.00 of 100.00 percent.')
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Overall scoring saved');

    expect($scene['edition']->refresh()->overall_scoring_method)->toBe(OverallScoringMethod::Percentage);
    expect(EditionCategoryWeight::query()->orderBy('category_id')->pluck('weight')->all())->toBe(['75.00', '25.00']);
    expect(AuditLogReader::all('edition.updated'))->toHaveCount(1);
});

it('shows the stored method and weights', function (): void {
    $scene = overallScoringPageScene();
    $scene['edition']->update(['overall_scoring_method' => OverallScoringMethod::Percentage]);
    EditionCategoryWeight::factory()->createOne(['edition_id' => $scene['edition']->id, 'category_id' => $scene['sports'], 'weight' => '100.00']);
    actingAs(Users::with(Role::SsgOfficer));

    $component = Livewire::test(OverallScoringPage::class);

    expect($component->get('data.method'))->toBe('percentage')
        ->and(array_values((array) $component->get('data.weights')))->toBe([['category_id' => (string) $scene['sports'], 'weight' => 100.0]]);
});

it('tells the officer weights that do not total 100 are refused and keeps the stored setting', function (): void {
    $scene = overallScoringPageScene();
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(OverallScoringPage::class)
        ->fillForm([
            'method' => 'percentage',
            'weights' => [['category_id' => $scene['sports'], 'weight' => '99.99']],
        ])
        ->call('save')
        ->assertNotified('Validation failed');

    expect($scene['edition']->refresh()->overall_scoring_method)->toBe(OverallScoringMethod::Accumulated);
    assertDatabaseCount('edition_category_weights', 0);
});

it('shows the lock and offers no save once a result of the edition is approved', function (): void {
    $scene = overallScoringPageScene();
    EventFactory::new()->forEdition($scene['edition']->id)->inCategory($scene['sports'])->locked()->createOne();
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(OverallScoringPage::class)
        ->assertSee('locked because a result of this edition is approved')
        ->assertDontSee('Save overall scoring');
});

it('refuses a forged save after the lock', function (): void {
    $scene = overallScoringPageScene();
    EventFactory::new()->forEdition($scene['edition']->id)->inCategory($scene['sports'])->locked()->createOne();
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(OverallScoringPage::class)
        ->set('data.method', 'percentage')
        ->set('data.weights', [['category_id' => (string) $scene['sports'], 'weight' => '100']])
        ->call('save')
        ->assertNotified('Forbidden');

    expect($scene['edition']->refresh()->overall_scoring_method)->toBe(OverallScoringMethod::Accumulated);
    expect(AuditLogReader::all('auth.denied'))->toHaveCount(1);
});

it('refuses a forged change of the edition the page works on', function (): void {
    overallScoringPageScene();
    $other = EditionFactory::new()->createOne();
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(OverallScoringPage::class)->set('editionId', $other->id);
})->throws(CannotUpdateLockedPropertyException::class);

it('says so when there is no active or selected edition and offers no form', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(OverallScoringPage::class)
        ->assertSee('There is no active or selected edition. Create and activate an edition first.')
        ->assertDontSee('Save overall scoring');
});
