<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Actions\DeleteVenueAction;
use App\Features\Directory\Exceptions\ForbiddenException;
use App\Features\Directory\Models\Venue;
use App\Features\Directory\Tests\Support\AuditLogReader;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

it('deletes an unused venue and audits its previous values', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $venue = Venue::factory()->withNotes('Closed on Sundays.')->create(['name' => 'Library']);

    app(DeleteVenueAction::class)->execute($user->toActorData(), $venue->id);

    assertModelMissing($venue);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('venue')
        ->and($audit[0]['subject_id'])->toBe($venue->id)
        ->and($audit[0]['after'])->toBeNull()
        ->and($audit[0]['before'])->toEqual(['name' => 'Library', 'notes' => 'Closed on Sundays.']);
});

it('lets an SSG officer and a JPG admin delete a venue', function (User $user): void {
    $venue = Venue::factory()->create();

    app(DeleteVenueAction::class)->execute($user->toActorData(), $venue->id);

    assertModelMissing($venue);
})->with([
    'ssg_officer' => fn (): User => User::factory()->ssgOfficer()->create(),
    'jpg_admin' => fn (): User => User::factory()->jpgAdmin()->create(),
]);

it('refuses to delete a venue that another table still references', function (): void {
    Schema::create('directory_probe_references', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('venue_id')->constrained('venues');
    });

    $user = User::factory()->ssgOfficer()->create();
    $venue = Venue::factory()->create();
    DB::table('directory_probe_references')->insert(['venue_id' => $venue->id]);

    $attempt = function () use ($user, $venue): void {
        app(DeleteVenueAction::class)->execute($user->toActorData(), $venue->id);
    };

    $exception = Thrown::by($attempt, RecordInUseException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This venue is still used by other records and cannot be deleted.')
        ->and($exception->problemExtensions())->toBe(['record' => 'venue']);
    assertModelExists($venue);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses roles that may not manage the directory, keeps the venue and audits the attempt', function (User $user): void {
    $venue = Venue::factory()->create();

    $attempt = function () use ($user, $venue): void {
        app(DeleteVenueAction::class)->execute($user->toActorData(), $venue->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    assertModelExists($venue);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'subject_type' => 'venue',
        'subject_id' => $venue->id,
        'before' => null,
        'after' => null,
        'reason' => 'directory.manage',
    ]]);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('reports an unknown venue as not found without auditing', function (): void {
    $user = User::factory()->ssgOfficer()->create();

    $attempt = function () use ($user): void {
        app(DeleteVenueAction::class)->execute($user->toActorData(), 999);
    };

    expect($attempt)->toThrow(ModelNotFoundException::class);
    assertDatabaseCount('audit_log', 0);
});
