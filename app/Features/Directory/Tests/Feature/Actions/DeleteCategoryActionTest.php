<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Actions\DeleteCategoryAction;
use App\Features\Directory\Exceptions\ForbiddenException;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Tests\Support\AuditLogReader;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Core\Problems\RecordInUseException;
use Database\Factories\EditionCategoryWeightFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

it('deletes an unused category and audits its previous values', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $category = Category::factory()->sortedAt(4)->create(['slug' => 'hiyas', 'name' => 'Hiyas', 'color_token' => 'red']);

    app(DeleteCategoryAction::class)->execute($user->toActorData(), $category->id);

    assertModelMissing($category);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('category')
        ->and($audit[0]['subject_id'])->toBe($category->id)
        ->and($audit[0]['after'])->toBeNull()
        ->and($audit[0]['before'])->toEqual([
            'slug' => 'hiyas',
            'name' => 'Hiyas',
            'color_token' => 'red',
            'sort' => 4,
        ]);
});

it('lets an SSG officer and a JPG admin delete a category', function (User $user): void {
    $category = Category::factory()->create();

    app(DeleteCategoryAction::class)->execute($user->toActorData(), $category->id);

    assertModelMissing($category);
})->with([
    'ssg_officer' => fn (): User => User::factory()->ssgOfficer()->create(),
    'jpg_admin' => fn (): User => User::factory()->jpgAdmin()->create(),
]);

it('refuses to delete a category that another table still references', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $category = Category::factory()->create();
    EventFactory::new()->forEdition(EditionFactory::new()->real()->createOne()->id)->inCategory($category->id)->createOne();

    $attempt = function () use ($user, $category): void {
        app(DeleteCategoryAction::class)->execute($user->toActorData(), $category->id);
    };

    $exception = Thrown::by($attempt, RecordInUseException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This category is still used by other records and cannot be deleted.')
        ->and($exception->problemExtensions())->toBe(['record' => 'category']);
    assertModelExists($category);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses to delete a category that carries an overall scoring weight', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $category = Category::factory()->create();
    EditionCategoryWeightFactory::new()->createOne(['category_id' => $category->id, 'weight' => '100.00']);

    $attempt = function () use ($user, $category): void {
        app(DeleteCategoryAction::class)->execute($user->toActorData(), $category->id);
    };

    expect(Thrown::by($attempt, RecordInUseException::class)->problemExtensions())->toBe(['record' => 'category']);
    assertModelExists($category);
});

it('refuses roles that may not manage the directory, keeps the category and audits the attempt', function (User $user): void {
    $category = Category::factory()->create();

    $attempt = function () use ($user, $category): void {
        app(DeleteCategoryAction::class)->execute($user->toActorData(), $category->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    assertModelExists($category);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'subject_type' => 'category',
        'subject_id' => $category->id,
        'before' => null,
        'after' => null,
        'reason' => 'directory.manage',
    ]]);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('reports an unknown category as not found without auditing', function (): void {
    $user = User::factory()->ssgOfficer()->create();

    $attempt = function () use ($user): void {
        app(DeleteCategoryAction::class)->execute($user->toActorData(), 999);
    };

    expect($attempt)->toThrow(ModelNotFoundException::class);
    assertDatabaseCount('audit_log', 0);
});
