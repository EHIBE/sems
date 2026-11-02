<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Actions\SaveCategoryAction;
use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\DTOs\SaveCategoryData;
use App\Features\Directory\Exceptions\DuplicateRecordException;
use App\Features\Directory\Exceptions\ForbiddenException;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Tests\Support\AuditLogReader;
use App\Features\Directory\Tests\Support\FailingAuditRecorder;
use App\Features\Directory\Tests\Support\RecordingDirectoryFollowUp;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

function sportsInput(?int $id = null): SaveCategoryData
{
    return new SaveCategoryData(id: $id, slug: 'sports', name: 'Sports', colorToken: 'green', sort: 1);
}

it('creates a category and audits the new values', function (): void {
    $user = User::factory()->ssgOfficer()->create();

    $saved = app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput());

    expect($saved->slug)->toBe('sports')
        ->and($saved->sort)->toBe(1);

    assertDatabaseHas('categories', [
        'id' => $saved->id,
        'slug' => 'sports',
        'name' => 'Sports',
        'color_token' => 'green',
        'sort' => 1,
    ]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('category')
        ->and($audit[0]['subject_id'])->toBe($saved->id)
        ->and($audit[0]['before'])->toBeNull()
        ->and($audit[0]['after'])->toEqual([
            'slug' => 'sports',
            'name' => 'Sports',
            'color_token' => 'green',
            'sort' => 1,
        ]);
});

it('lets an SSG officer and a JPG admin save a category', function (User $user): void {
    $saved = app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput());

    assertDatabaseHas('categories', ['id' => $saved->id, 'slug' => 'sports']);
})->with([
    'ssg_officer' => fn (): User => User::factory()->ssgOfficer()->create(),
    'jpg_admin' => fn (): User => User::factory()->jpgAdmin()->create(),
]);

it('updates a category and audits only the changed fields with their previous values', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $category = Category::factory()->sortedAt(1)->create(['slug' => 'sports', 'name' => 'Sports', 'color_token' => 'green']);

    $saved = app(SaveCategoryAction::class)->execute($user->toActorData(), new SaveCategoryData(
        id: $category->id,
        slug: 'sports',
        name: 'Sports and Games',
        colorToken: 'teal',
        sort: 1,
    ));

    expect($saved->name)->toBe('Sports and Games')
        ->and($saved->colorToken)->toBe('teal');

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_id'])->toBe($category->id)
        ->and($audit[0]['before'])->toEqual(['name' => 'Sports', 'color_token' => 'green'])
        ->and($audit[0]['after'])->toEqual(['name' => 'Sports and Games', 'color_token' => 'teal']);
});

it('writes nothing and audits nothing when the input equals the stored values', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $category = Category::factory()->sortedAt(1)->create(['slug' => 'sports', 'name' => 'Sports', 'color_token' => 'green']);

    $saved = app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput($category->id));

    expect($saved->id)->toBe($category->id)
        ->and(AuditLogReader::all())->toBe([]);
});

it('refuses roles that may not manage the directory and audits the denied attempt', function (User $user): void {
    $attempt = fn (): mixed => app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput());

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('categories', 0);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'subject_type' => 'category',
        'subject_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'directory.manage',
    ]]);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('rejects a duplicate slug with a validation problem and writes nothing', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    Category::factory()->create(['slug' => 'sports']);

    $attempt = fn (): mixed => app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput());

    $exception = Thrown::by($attempt, DuplicateRecordException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('A category with this slug already exists.')
        ->and($exception->problemExtensions())->toBe(['record' => 'category', 'field' => 'slug']);
    assertDatabaseCount('categories', 1);
    expect(AuditLogReader::all())->toBe([]);
});

it('rolls the new category back when the audit row cannot be written', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput());

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('categories', 0);
});

it('reports an unknown category as not found without auditing', function (): void {
    $user = User::factory()->ssgOfficer()->create();

    $attempt = fn (): mixed => app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput(999));

    expect($attempt)->toThrow(ModelNotFoundException::class);
    expect(AuditLogReader::all())->toBe([]);
});

it('asks for the follow-up once when a saved category is renamed', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $category = Category::factory()->create(['slug' => 'sports', 'name' => 'Athletics', 'color_token' => 'green', 'sort' => 1]);
    $followUp = new RecordingDirectoryFollowUp;
    app()->instance(DirectoryChangeFollowUp::class, $followUp);

    app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput($category->id));

    expect($followUp->categoryChanges)->toBe(1)
        ->and($followUp->departmentChanges)->toBe(0);
});

it('skips the follow-up for a new category and for a change that keeps the name', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $category = Category::factory()->create(['slug' => 'arts', 'name' => 'Sports', 'color_token' => 'blue', 'sort' => 4]);
    $followUp = new RecordingDirectoryFollowUp;
    app()->instance(DirectoryChangeFollowUp::class, $followUp);

    app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput($category->id));
    app(SaveCategoryAction::class)->execute($user->toActorData(), new SaveCategoryData(id: null, slug: 'arts', name: 'Arts', colorToken: 'purple', sort: 2));

    expect($followUp->categoryChanges)->toBe(0);
    assertDatabaseHas('categories', ['id' => $category->id, 'slug' => 'sports', 'color_token' => 'green', 'sort' => 1]);
});

it('rolls the rename and its audit row back when the follow-up fails', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $category = Category::factory()->create(['slug' => 'sports', 'name' => 'Athletics', 'color_token' => 'green', 'sort' => 1]);
    app()->instance(DirectoryChangeFollowUp::class, new RecordingDirectoryFollowUp(fails: true));

    $attempt = fn (): mixed => app(SaveCategoryAction::class)->execute($user->toActorData(), sportsInput($category->id));

    expect($attempt)->toThrow(RuntimeException::class, 'The standings could not be refreshed.');
    assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Athletics']);
    expect(AuditLogReader::all())->toBe([]);
});
