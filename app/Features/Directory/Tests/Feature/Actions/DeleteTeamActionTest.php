<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Actions\DeleteTeamAction;
use App\Features\Directory\Exceptions\ForbiddenException;
use App\Features\Directory\Models\Team;
use App\Features\Directory\Tests\Support\AuditLogReader;
use App\Features\Directory\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Core\Problems\RecordInUseException;
use Database\Factories\EventEntryFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

it('deletes an unused team and audits its previous values', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->withOutline('#6B7280')->create([
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'squad_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'logo_path' => 'logos/chs.png',
    ]);

    app(DeleteTeamAction::class)->execute($user->toActorData(), $team->id);

    assertModelMissing($team);
    expect(Team::withTrashed()->find($team->id))->toBeNull();

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('team')
        ->and($audit[0]['subject_id'])->toBe($team->id)
        ->and($audit[0]['after'])->toBeNull()
        ->and($audit[0]['before'])->toEqual([
            'code' => 'CHS',
            'name' => 'College of Health Sciences',
            'squad_name' => 'White Wolves',
            'color_fill' => '#FFFFFF',
            'color_text' => '#000000',
            'color_outline' => '#6B7280',
            'logo_path' => 'logos/chs.png',
        ]);
});

it('lets an SSG officer and a JPG admin delete a team', function (User $user): void {
    $team = Team::factory()->create();

    app(DeleteTeamAction::class)->execute($user->toActorData(), $team->id);

    assertModelMissing($team);
})->with([
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'admin' => fn (): User => User::factory()->admin()->create(),
]);

it('refuses to delete a team that an event still enters', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->createOne();
    EventEntryFactory::new()->forTeam($team->id)->createOne();

    $attempt = function () use ($user, $team): void {
        app(DeleteTeamAction::class)->execute($user->toActorData(), $team->id);
    };

    $exception = Thrown::by($attempt, RecordInUseException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This team is still used by other records and cannot be deleted.')
        ->and($exception->problemExtensions())->toBe(['record' => 'team']);
    assertModelExists($team);
    expect($team->fresh()?->trashed())->toBeFalse()
        ->and(AuditLogReader::all())->toBe([]);
});

it('still refuses to delete a team that only a removed entry names', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->createOne();
    EventEntryFactory::new()->forTeam($team->id)->createOne()->delete();

    $attempt = function () use ($user, $team): void {
        app(DeleteTeamAction::class)->execute($user->toActorData(), $team->id);
    };

    expect($attempt)->toThrow(RecordInUseException::class);
    assertModelExists($team);
});

it('refuses roles that may not manage the directory, keeps the team and audits the attempt', function (User $user): void {
    $team = Team::factory()->create();

    $attempt = function () use ($user, $team): void {
        app(DeleteTeamAction::class)->execute($user->toActorData(), $team->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    assertModelExists($team);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'subject_type' => 'team',
        'subject_id' => $team->id,
        'before' => null,
        'after' => null,
        'reason' => 'directory.manage',
    ]]);
})->with([
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('keeps the team when the audit row cannot be written', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->create();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = function () use ($user, $team): void {
        app(DeleteTeamAction::class)->execute($user->toActorData(), $team->id);
    };

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseHas('teams', ['id' => $team->id]);
});

it('reports an unknown team as not found without auditing', function (): void {
    $user = User::factory()->organizer()->create();

    $attempt = function () use ($user): void {
        app(DeleteTeamAction::class)->execute($user->toActorData(), 999);
    };

    expect($attempt)->toThrow(ModelNotFoundException::class);
    assertDatabaseCount('audit_log', 0);
});
