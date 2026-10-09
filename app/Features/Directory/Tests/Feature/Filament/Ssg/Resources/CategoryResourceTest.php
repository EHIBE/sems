<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages\CreateCategory;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages\EditCategory;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages\ListCategories;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Tests\Support\AuditLogReader;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

it('lists categories by sort order and then name', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $bravo = Category::factory()->sortedAt(2)->create(['slug' => 'bravo', 'name' => 'Bravo']);
    $zulu = Category::factory()->sortedAt(1)->create(['slug' => 'zulu', 'name' => 'Zulu']);
    $alpha = Category::factory()->sortedAt(2)->create(['slug' => 'alpha', 'name' => 'Alpha']);

    Livewire::test(ListCategories::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$zulu, $alpha, $bravo], inOrder: true);
});

it('encodes category names that contain markup', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    Category::factory()->create(['slug' => 'xss', 'name' => '<script>alert(1)</script>']);

    Livewire::test(ListCategories::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('creates a category through the save action and audits it', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    actingAs($user);

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Sports', 'slug' => 'sports', 'color_token' => 'green', 'sort' => 1])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('categories', ['slug' => 'sports', 'name' => 'Sports', 'color_token' => 'green', 'sort' => 1]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('category')
        ->and($audit[0]['before'])->toBeNull();
});

it('shows a required error for every empty category field', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => '', 'slug' => '', 'color_token' => '', 'sort' => ''])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'slug' => 'required', 'color_token' => 'required', 'sort' => 'required']);

    assertDatabaseCount('categories', 0);
});

it('rejects a category slug that is not lowercase words joined by hyphens', function (string $slug): void {
    actingAs(User::factory()->ssgOfficer()->create());

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Sports', 'slug' => $slug, 'color_token' => 'green', 'sort' => 1])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'regex']);

    assertDatabaseCount('categories', 0);
})->with([
    'uppercase' => 'Sports',
    'space' => 'socio cultural',
    'leading hyphen' => '-sports',
    'markup' => '<b>sports</b>',
]);

it('rejects a sort order outside the stored range', function (int|string $sort): void {
    actingAs(User::factory()->ssgOfficer()->create());

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Sports', 'slug' => 'sports', 'color_token' => 'green', 'sort' => $sort])
        ->call('create')
        ->assertHasFormErrors(['sort']);

    assertDatabaseCount('categories', 0);
})->with([
    'negative' => -1,
    'too large' => 65536,
    'not a number' => 'first',
]);

it('rejects a category slug that already exists', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    Category::factory()->create(['slug' => 'sports']);

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Sports again', 'slug' => 'sports', 'color_token' => 'green', 'sort' => 1])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);

    assertDatabaseCount('categories', 1);
});

it('tells the officer when another save takes the slug first and stores nothing', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    Category::creating(function (): void {
        DB::table('categories')->insert([
            'slug' => 'sports',
            'name' => 'Other',
            'color_token' => 'blue',
            'sort' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Sports', 'slug' => 'sports', 'color_token' => 'green', 'sort' => 1])
        ->call('create')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('categories', 0);
    expect(AuditLogReader::all())->toBe([]);
});

it('tells the officer when another save takes the new slug first and changes nothing', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $category = Category::factory()->create(['slug' => 'sports', 'name' => 'Sports']);
    Category::updating(function (): void {
        DB::table('categories')->insert([
            'slug' => 'academic',
            'name' => 'Other',
            'color_token' => 'blue',
            'sort' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
        ->fillForm(['slug' => 'academic'])
        ->call('save')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('categories', 1);
    assertDatabaseHas('categories', ['id' => $category->id, 'slug' => 'sports']);
});

it('edits a category through the save action and audits the change', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    actingAs($user);
    $category = Category::factory()->sortedAt(1)->create(['slug' => 'sports', 'name' => 'Sports', 'color_token' => 'green']);

    Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
        ->assertFormSet(['slug' => 'sports', 'sort' => 1])
        ->fillForm(['sort' => 7])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('categories', ['id' => $category->id, 'slug' => 'sports', 'sort' => 7]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_id'])->toBe($category->id)
        ->and($audit[0]['before'])->toEqual(['sort' => 1])
        ->and($audit[0]['after'])->toEqual(['sort' => 7]);
});

it('deletes an unused category from the table through the delete action and audits it', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    actingAs($user);
    $category = Category::factory()->create();

    Livewire::test(ListCategories::class)
        ->callTableAction('delete', $category);

    assertModelMissing($category);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_id'])->toBe($category->id)
        ->and($audit[0]['after'])->toBeNull();
});

it('deletes a category from its edit page', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $category = Category::factory()->create();

    Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
        ->callAction('delete')
        ->assertRedirect();

    assertModelMissing($category);
});

it('tells the officer a category that is still used cannot be deleted and keeps it', function (): void {
    Schema::create('directory_probe_references', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('category_id')->constrained('categories');
    });
    actingAs(User::factory()->ssgOfficer()->create());
    $category = Category::factory()->create();
    DB::table('directory_probe_references')->insert(['category_id' => $category->id]);

    Livewire::test(ListCategories::class)
        ->callTableAction('delete', $category)
        ->assertNotified('Validation failed');

    assertModelExists($category);
    expect(AuditLogReader::all())->toBe([]);
});

it('lets every role open the list and only SSG officers and JPG admins create', function (User $user, bool $canCreate): void {
    actingAs($user);

    expect(CategoryResource::canViewAny())->toBeTrue()
        ->and(CategoryResource::canCreate())->toBe($canCreate);
})->with([
    'ssg_officer' => [fn (): User => User::factory()->ssgOfficer()->create(), true],
    'jpg_admin' => [fn (): User => User::factory()->jpgAdmin()->create(), true],
    'coa_member' => [fn (): User => User::factory()->coaMember()->create(), false],
    'tvp_staff' => [fn (): User => User::factory()->tvpStaff()->create(), false],
    'volunteer' => [fn (): User => User::factory()->volunteer()->create(), false],
]);

it('shows read-only roles the list without edit or delete actions', function (User $user): void {
    actingAs($user);
    $category = Category::factory()->create();

    Livewire::test(ListCategories::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$category])
        ->assertTableActionHidden('edit', $category)
        ->assertTableActionHidden('delete', $category);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('forbids read-only roles from opening the create and edit pages', function (User $user): void {
    actingAs($user);
    $category = Category::factory()->create();

    Livewire::test(CreateCategory::class)->assertForbidden();
    Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])->assertForbidden();
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('keeps a category when a read-only role forges the delete action', function (User $user): void {
    actingAs($user);
    $category = Category::factory()->create();

    Livewire::test(ListCategories::class)
        ->mountAction(TestAction::make('delete')->table($category))
        ->callMountedAction();

    assertModelExists($category);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);
