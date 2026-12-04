<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Actions\AssignCoverageAction;
use App\Features\Coverage\Actions\UnassignCoverageAction;
use App\Features\Coverage\DTOs\CoverageChangeData;
use App\Features\Coverage\Exceptions\CoverageValidationException;
use App\Features\Coverage\Exceptions\ForbiddenException;
use App\Features\Coverage\Tests\Support\AuditLogReader;
use App\Features\Coverage\Tests\Support\CoverageWorld;
use App\Shared\Authorization\ActorData;
use Database\Factories\CoverageAssignmentFactory;
use Database\Factories\EditionFactory;
use Database\Factories\PublicationStaffFactory;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseMissing;

function coverageActor(): ActorData
{
    return User::factory()->publication()->create()->toActorData();
}

it('assigns many staff to many rounds, ignores duplicates and audits each round', function (): void {
    $editionId = CoverageWorld::edition();
    $rounds = [CoverageWorld::round($editionId), CoverageWorld::round($editionId)];
    $writer = PublicationStaffFactory::new()->forEdition($editionId)->writer()->createOne();
    $photographer = PublicationStaffFactory::new()->forEdition($editionId)->photojournalist()->createOne();
    CoverageAssignmentFactory::new()->forRound($rounds[0])->forStaff($writer->id)->createOne();
    $action = resolve(AssignCoverageAction::class);

    $added = $action->execute(coverageActor(), new CoverageChangeData($rounds, [$writer->id, $photographer->id]));

    expect($added)->toBe(3);
    assertDatabaseCount('coverage_assignments', 4);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(2)
        ->and($audit[0]['action'])->toBe('coverage.assigned')
        ->and($audit[0]['subject_type'])->toBe('round')
        ->and($audit[0]['before'])->toBe(['staff_ids' => [$writer->id]])
        ->and($audit[0]['after'])->toBe(['staff_ids' => [$writer->id, $photographer->id]]);

    expect($action->execute(coverageActor(), new CoverageChangeData($rounds, [$writer->id])))->toBe(0)
        ->and(AuditLogReader::all())->toHaveCount(2);
});

it('refuses inactive staff, staff of another edition, unknown rounds and empty input', function (string $case): void {
    $editionId = CoverageWorld::edition();
    $round = CoverageWorld::round($editionId);
    $staff = PublicationStaffFactory::new()->forEdition($editionId)->createOne()->id;

    $input = match ($case) {
        'inactive staff' => new CoverageChangeData([$round], [PublicationStaffFactory::new()->forEdition($editionId)->inactive()->createOne()->id]),
        'staff of another edition' => new CoverageChangeData([$round], [PublicationStaffFactory::new()->createOne()->id]),
        'round of another edition' => new CoverageChangeData([CoverageWorld::round(EditionFactory::new()->rehearsal()->createOne()->id)], [$staff]),
        default => new CoverageChangeData([], [$staff]),
    };

    $attempt = fn (): mixed => resolve(AssignCoverageAction::class)->execute(coverageActor(), $input);

    expect($attempt)->toThrow(CoverageValidationException::class);
    assertDatabaseCount('coverage_assignments', 0);
})->with(['inactive staff', 'staff of another edition', 'round of another edition', 'no rounds']);

it('unassigns staff and audits only the rounds that changed', function (): void {
    $editionId = CoverageWorld::edition();
    $rounds = [CoverageWorld::round($editionId), CoverageWorld::round($editionId)];
    $staff = PublicationStaffFactory::new()->forEdition($editionId)->createOne();
    CoverageAssignmentFactory::new()->forRound($rounds[0])->forStaff($staff->id)->createOne();

    $removed = resolve(UnassignCoverageAction::class)->execute(coverageActor(), new CoverageChangeData($rounds, [$staff->id]));

    expect($removed)->toBe(1);
    assertDatabaseMissing('coverage_assignments', ['round_id' => $rounds[0]]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('coverage.unassigned')
        ->and($audit[0]['subject_id'])->toBe($rounds[0])
        ->and($audit[0]['after'])->toBe(['staff_ids' => []]);
});

it('refuses every role but publication on both actions and audits the denial', function (User $user, string $action): void {
    $editionId = CoverageWorld::edition();
    $input = new CoverageChangeData([CoverageWorld::round($editionId)], [PublicationStaffFactory::new()->forEdition($editionId)->createOne()->id]);

    $attempt = fn (): int => $action === AssignCoverageAction::class ? resolve(AssignCoverageAction::class)->execute($user->toActorData(), $input) : resolve(UnassignCoverageAction::class)->execute($user->toActorData(), $input);

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('coverage_assignments', 0);
    expect(AuditLogReader::all()[0])->toMatchArray(['action' => 'auth.denied', 'reason' => 'publication.coverage.manage']);
})->with([
    'admin' => fn (): User => User::factory()->admin()->create(),
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
])->with([AssignCoverageAction::class, UnassignCoverageAction::class]);
