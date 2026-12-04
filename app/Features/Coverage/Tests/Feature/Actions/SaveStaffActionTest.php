<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Actions\SaveStaffAction;
use App\Features\Coverage\DTOs\SaveStaffData;
use App\Features\Coverage\Enums\StaffRole;
use App\Features\Coverage\Exceptions\CoverageValidationException;
use App\Features\Coverage\Exceptions\ForbiddenException;
use App\Features\Coverage\Tests\Support\AuditLogReader;
use App\Features\Coverage\Tests\Support\CoverageWorld;
use App\Features\Coverage\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use Database\Factories\PublicationStaffFactory;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('creates a staff member in the current edition with a trimmed name and audits it', function (): void {
    $editionId = CoverageWorld::edition();
    $user = User::factory()->publication()->create();

    $saved = resolve(SaveStaffAction::class)->execute($user->toActorData(), new SaveStaffData(null, '  Ana Reyes  ', StaffRole::Writer));

    assertDatabaseHas('publication_staff', ['id' => $saved->id, 'edition_id' => $editionId, 'name' => 'Ana Reyes', 'role' => 'writer', 'is_active' => true]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('publication_staff.created')
        ->and($audit[0]['subject_type'])->toBe('publication_staff')
        ->and($audit[0]['before'])->toBeNull()
        ->and($audit[0]['after'])->toMatchArray(['name' => 'Ana Reyes', 'role' => 'writer']);
});

it('updates a staff member and audits before and after', function (): void {
    $staff = PublicationStaffFactory::new()->createOne(['name' => 'Ana Reyes']);
    $user = User::factory()->publication()->create();

    resolve(SaveStaffAction::class)->execute($user->toActorData(), new SaveStaffData($staff->id, 'Ana Cruz', StaffRole::Photojournalist));

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('publication_staff.updated')
        ->and($audit[0]['before'])->toMatchArray(['name' => 'Ana Reyes', 'role' => 'writer'])
        ->and($audit[0]['after'])->toMatchArray(['name' => 'Ana Cruz', 'role' => 'photojournalist']);
});

it('audits nothing when an update changes nothing', function (): void {
    $staff = PublicationStaffFactory::new()->createOne(['name' => 'Ana Reyes']);
    $user = User::factory()->publication()->create();

    resolve(SaveStaffAction::class)->execute($user->toActorData(), new SaveStaffData($staff->id, 'Ana Reyes', StaffRole::Writer));

    expect(AuditLogReader::all())->toBe([]);
});

it('rejects a name outside 2 to 80 characters', function (string $name): void {
    CoverageWorld::edition();
    $user = User::factory()->publication()->create();

    $attempt = fn (): mixed => resolve(SaveStaffAction::class)->execute($user->toActorData(), new SaveStaffData(null, $name, StaffRole::Writer));

    expect($attempt)->toThrow(CoverageValidationException::class);
    assertDatabaseCount('publication_staff', 0);
})->with(['too short' => ['A'], 'blank' => ['   '], 'too long' => [str_repeat('a', 81)]]);

it('accepts names of exactly 2 and 80 characters', function (string $name): void {
    CoverageWorld::edition();
    $user = User::factory()->publication()->create();

    resolve(SaveStaffAction::class)->execute($user->toActorData(), new SaveStaffData(null, $name, StaffRole::Writer));

    assertDatabaseCount('publication_staff', 1);
})->with(['two' => ['Al'], 'eighty' => [str_repeat('a', 80)]]);

it('rejects a duplicate name and role in the same edition but allows the other role', function (): void {
    $editionId = CoverageWorld::edition();
    PublicationStaffFactory::new()->forEdition($editionId)->createOne(['name' => 'Ana Reyes']);
    $user = User::factory()->publication()->create();
    $action = resolve(SaveStaffAction::class);

    $attempt = fn (): mixed => $action->execute($user->toActorData(), new SaveStaffData(null, 'Ana Reyes', StaffRole::Writer));

    expect($attempt)->toThrow(CoverageValidationException::class);

    $action->execute($user->toActorData(), new SaveStaffData(null, 'Ana Reyes', StaffRole::Photojournalist));

    assertDatabaseCount('publication_staff', 2);
});

it('refuses every role but publication and audits the denial', function (User $user): void {
    CoverageWorld::edition();

    $attempt = fn (): mixed => resolve(SaveStaffAction::class)->execute($user->toActorData(), new SaveStaffData(null, 'Ana Reyes', StaffRole::Writer));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('publication_staff', 0);
    expect(AuditLogReader::all()[0])->toMatchArray(['action' => 'auth.denied', 'subject_type' => 'publication_staff', 'reason' => 'publication.staff.manage']);
})->with([
    'admin' => fn (): User => User::factory()->admin()->create(),
    'super admin' => fn (): User => User::factory()->superAdmin()->create(),
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('rolls the staff member back when the audit row cannot be written', function (): void {
    CoverageWorld::edition();
    $user = User::factory()->publication()->create();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => resolve(SaveStaffAction::class)->execute($user->toActorData(), new SaveStaffData(null, 'Ana Reyes', StaffRole::Writer));

    expect($attempt)->toThrow(RuntimeException::class);
    assertDatabaseCount('publication_staff', 0);
});
