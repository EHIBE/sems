<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Actions\SetStaffActiveAction;
use App\Features\Coverage\Exceptions\ForbiddenException;
use App\Features\Coverage\Tests\Support\AuditLogReader;
use Database\Factories\PublicationStaffFactory;

use function Pest\Laravel\assertDatabaseHas;

it('deactivates and reactivates a staff member and audits each change', function (): void {
    $staff = PublicationStaffFactory::new()->createOne();
    $actor = User::factory()->publication()->create()->toActorData();
    $action = resolve(SetStaffActiveAction::class);

    $action->execute($actor, $staff->id, false);
    assertDatabaseHas('publication_staff', ['id' => $staff->id, 'is_active' => false]);

    $action->execute($actor, $staff->id, true);
    assertDatabaseHas('publication_staff', ['id' => $staff->id, 'is_active' => true]);

    $audit = AuditLogReader::all();

    expect(array_column($audit, 'action'))->toBe(['publication_staff.deactivated', 'publication_staff.reactivated'])
        ->and($audit[0]['before'])->toMatchArray(['is_active' => true])
        ->and($audit[0]['after'])->toMatchArray(['is_active' => false]);
});

it('audits nothing when the state already matches', function (): void {
    $staff = PublicationStaffFactory::new()->createOne();

    resolve(SetStaffActiveAction::class)->execute(User::factory()->publication()->create()->toActorData(), $staff->id, true);

    expect(AuditLogReader::all())->toBe([]);
});

it('refuses an admin and audits the denial', function (): void {
    $staff = PublicationStaffFactory::new()->createOne();
    $attempt = fn (): mixed => resolve(SetStaffActiveAction::class)->execute(User::factory()->admin()->create()->toActorData(), $staff->id, false);

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseHas('publication_staff', ['id' => $staff->id, 'is_active' => true]);
    expect(AuditLogReader::all()[0]['action'])->toBe('auth.denied');
});
