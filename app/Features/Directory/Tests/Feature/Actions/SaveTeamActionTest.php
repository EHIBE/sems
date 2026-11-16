<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Actions\SaveTeamAction;
use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\DTOs\SaveTeamData;
use App\Features\Directory\Exceptions\DuplicateRecordException;
use App\Features\Directory\Exceptions\ForbiddenException;
use App\Features\Directory\Models\Team;
use App\Features\Directory\Tests\Support\AuditLogReader;
use App\Features\Directory\Tests\Support\FailingAuditRecorder;
use App\Features\Directory\Tests\Support\RecordingDirectoryFollowUp;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

function businessCollegeInput(?int $id = null): SaveTeamData
{
    return new SaveTeamData(
        id: $id,
        code: 'BC',
        name: 'Business College',
        squadName: 'Red Lions',
        colorFill: '#C8102E',
        colorText: '#FFFFFF',
        colorOutline: null,
    );
}

it('creates a team and audits the new values', function (): void {
    $user = User::factory()->organizer()->create();

    $saved = app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput());

    expect($saved->code)->toBe('BC')
        ->and($saved->squadName)->toBe('Red Lions')
        ->and($saved->colorOutline)->toBeNull()
        ->and($saved->logoPath)->toBeNull();

    assertDatabaseHas('teams', [
        'id' => $saved->id,
        'code' => 'BC',
        'name' => 'Business College',
        'squad_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_type'])->toBe('user')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('team')
        ->and($audit[0]['subject_id'])->toBe($saved->id)
        ->and($audit[0]['before'])->toBeNull()
        ->and($audit[0]['after'])->toEqual([
            'code' => 'BC',
            'name' => 'Business College',
            'squad_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
        ]);
});

it('lets an SSG officer and a JPG admin save a team', function (User $user): void {
    $saved = app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput());

    assertDatabaseHas('teams', ['id' => $saved->id, 'code' => 'BC']);
})->with([
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'admin' => fn (): User => User::factory()->admin()->create(),
]);

it('updates a team and audits only the changed fields with their previous values', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->create([
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'squad_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'color_outline' => null,
    ]);

    $saved = app(SaveTeamAction::class)->execute($user->toActorData(), new SaveTeamData(
        id: $team->id,
        code: 'CHS',
        name: 'College of Health Science',
        squadName: 'White Wolves',
        colorFill: '#FFFFFF',
        colorText: '#000000',
        colorOutline: '#6B7280',
    ));

    expect($saved->id)->toBe($team->id)
        ->and($saved->name)->toBe('College of Health Science')
        ->and($saved->colorOutline)->toBe('#6B7280');

    assertDatabaseHas('teams', [
        'id' => $team->id,
        'name' => 'College of Health Science',
        'color_outline' => '#6B7280',
    ]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_id'])->toBe($team->id)
        ->and($audit[0]['before'])->toEqual([
            'name' => 'College of Health Sciences',
            'color_outline' => null,
        ])
        ->and($audit[0]['after'])->toEqual([
            'name' => 'College of Health Science',
            'color_outline' => '#6B7280',
        ]);
});

it('writes nothing and audits nothing when the input equals the stored values', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->create([
        'code' => 'BC',
        'name' => 'Business College',
        'squad_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);

    $saved = app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput($team->id));

    expect($saved->id)->toBe($team->id)
        ->and(AuditLogReader::all())->toBe([]);
});

it('never touches the logo path of a team', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->create(['code' => 'BC', 'logo_path' => 'logos/bc.png']);

    $saved = app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput($team->id));

    expect($saved->logoPath)->toBe('logos/bc.png');
    assertDatabaseHas('teams', ['id' => $team->id, 'logo_path' => 'logos/bc.png']);
});

it('refuses roles that may not manage the directory and audits the denied attempt', function (User $user): void {
    $attempt = fn (): mixed => app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput());

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('teams', 0);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'subject_type' => 'team',
        'subject_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'directory.manage',
    ]]);
})->with([
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('leaves a team unchanged when a forbidden role tries to update it', function (): void {
    $user = User::factory()->publication()->create();
    $team = Team::factory()->create(['code' => 'BC', 'name' => 'Business College']);

    $attempt = fn (): mixed => app(SaveTeamAction::class)->execute($user->toActorData(), new SaveTeamData(
        id: $team->id,
        code: 'BC',
        name: 'Hijacked',
        squadName: 'Red Lions',
        colorFill: '#C8102E',
        colorText: '#FFFFFF',
        colorOutline: null,
    ));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Business College']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['subject_id'])->toBe($team->id);
});

it('rejects a duplicate code with a validation problem and writes nothing', function (): void {
    $user = User::factory()->organizer()->create();
    Team::factory()->create(['code' => 'BC']);

    $attempt = fn (): mixed => app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput());

    $exception = Thrown::by($attempt, DuplicateRecordException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('A team with this code already exists.')
        ->and($exception->problemExtensions())->toBe(['record' => 'team', 'field' => 'code']);
    assertDatabaseCount('teams', 1);
    expect(AuditLogReader::all())->toBe([]);
});

it('rolls the new team back when the audit row cannot be written', function (): void {
    $user = User::factory()->organizer()->create();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput());

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('teams', 0);
});

it('rolls an update back when the audit row cannot be written', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->create(['code' => 'BC', 'name' => 'Old name']);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput($team->id));

    expect($attempt)->toThrow(RuntimeException::class);
    assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Old name']);
});

it('reports an unknown team as not found without auditing', function (): void {
    $user = User::factory()->organizer()->create();

    $attempt = fn (): mixed => app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput(999));

    expect($attempt)->toThrow(ModelNotFoundException::class);
    expect(AuditLogReader::all())->toBe([]);
});

it('asks for the follow-up once when a saved team changes', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->create(['code' => 'BC', 'color_fill' => '#FFFFFF']);
    $followUp = new RecordingDirectoryFollowUp;
    app()->instance(DirectoryChangeFollowUp::class, $followUp);

    app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput($team->id));

    expect($followUp->teamChanges)->toBe(1)
        ->and($followUp->categoryChanges)->toBe(0);
});

it('skips the follow-up for a new team and for a save without a change', function (): void {
    $user = User::factory()->organizer()->create();
    $followUp = new RecordingDirectoryFollowUp;
    app()->instance(DirectoryChangeFollowUp::class, $followUp);

    $created = app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput());
    app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput($created->id));

    expect($followUp->teamChanges)->toBe(0);
});

it('rolls the change and its audit row back when the follow-up fails', function (): void {
    $user = User::factory()->organizer()->create();
    $team = Team::factory()->create(['code' => 'BC', 'color_fill' => '#FFFFFF']);
    app()->instance(DirectoryChangeFollowUp::class, new RecordingDirectoryFollowUp(fails: true));

    $attempt = fn (): mixed => app(SaveTeamAction::class)->execute($user->toActorData(), businessCollegeInput($team->id));

    expect($attempt)->toThrow(RuntimeException::class, 'The standings could not be refreshed.');
    assertDatabaseHas('teams', ['id' => $team->id, 'color_fill' => '#FFFFFF']);
    expect(AuditLogReader::all())->toBe([]);
});
