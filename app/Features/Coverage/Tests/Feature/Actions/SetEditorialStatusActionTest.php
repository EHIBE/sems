<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Actions\SetEditorialStatusAction;
use App\Features\Coverage\DTOs\SetEditorialStatusData;
use App\Features\Coverage\Enums\EditorialStatus;
use App\Features\Coverage\Exceptions\CoverageValidationException;
use App\Features\Coverage\Exceptions\ForbiddenException;
use App\Features\Coverage\Tests\Support\AuditLogReader;
use App\Features\Coverage\Tests\Support\CoverageWorld;
use App\Shared\Authorization\ActorData;
use Database\Factories\EditionFactory;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

function statusActor(): ActorData
{
    return User::factory()->publication()->create()->toActorData();
}

it('moves a round forward and back and audits every change', function (): void {
    $roundId = CoverageWorld::round(CoverageWorld::edition());
    $action = resolve(SetEditorialStatusAction::class);

    $action->execute(statusActor(), new SetEditorialStatusData($roundId, EditorialStatus::PubmatCreated, null));
    $action->execute(statusActor(), new SetEditorialStatusData($roundId, EditorialStatus::Posted, 'https://example.test/post'));
    $action->execute(statusActor(), new SetEditorialStatusData($roundId, EditorialStatus::Pending, null));

    assertDatabaseCount('round_editorial_statuses', 1);
    assertDatabaseHas('round_editorial_statuses', ['round_id' => $roundId, 'status' => 'pending', 'post_url' => null]);

    $audit = AuditLogReader::all();

    expect(array_column($audit, 'action'))->toBe(['editorial_status.changed', 'editorial_status.changed', 'editorial_status.changed'])
        ->and($audit[0]['before'])->toBe(['status' => 'pending', 'post_url' => null])
        ->and($audit[1]['after'])->toBe(['status' => 'posted', 'post_url' => 'https://example.test/post'])
        ->and($audit[2]['before'])->toBe(['status' => 'posted', 'post_url' => 'https://example.test/post']);
});

it('audits nothing when the status is unchanged', function (): void {
    $roundId = CoverageWorld::round(CoverageWorld::edition());
    $action = resolve(SetEditorialStatusAction::class);

    $action->execute(statusActor(), new SetEditorialStatusData($roundId, EditorialStatus::PubmatCreated, null));
    $action->execute(statusActor(), new SetEditorialStatusData($roundId, EditorialStatus::PubmatCreated, null));

    expect(AuditLogReader::all())->toHaveCount(1);
});

it('accepts only an https link of at most 2048 characters', function (string $url, bool $valid): void {
    $roundId = CoverageWorld::round(CoverageWorld::edition());
    $attempt = fn () => resolve(SetEditorialStatusAction::class)->execute(statusActor(), new SetEditorialStatusData($roundId, EditorialStatus::Posted, $url));

    if ($valid) {
        $attempt();
        assertDatabaseCount('round_editorial_statuses', 1);

        return;
    }

    expect($attempt)->toThrow(CoverageValidationException::class);
    assertDatabaseCount('round_editorial_statuses', 0);
})->with([
    'https' => ['https://example.test/p', true],
    'http' => ['http://example.test/p', false],
    'javascript' => ['javascript:alert(1)', false],
    'no scheme' => ['example.test/p', false],
    'too long' => ['https://example.test/'.str_repeat('a', 2040), false],
]);

it('refuses a round of another edition', function (): void {
    CoverageWorld::edition();
    $roundId = CoverageWorld::round(EditionFactory::new()->rehearsal()->createOne()->id);

    $attempt = fn () => resolve(SetEditorialStatusAction::class)->execute(statusActor(), new SetEditorialStatusData($roundId, EditorialStatus::Posted, null));

    expect($attempt)->toThrow(CoverageValidationException::class);
});

it('refuses every role but publication and audits the denial', function (User $user): void {
    $roundId = CoverageWorld::round(CoverageWorld::edition());

    $attempt = fn () => resolve(SetEditorialStatusAction::class)->execute($user->toActorData(), new SetEditorialStatusData($roundId, EditorialStatus::Posted, null));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('round_editorial_statuses', 0);
    expect(AuditLogReader::all()[0])->toMatchArray(['action' => 'auth.denied', 'subject_type' => 'editorial_status']);
})->with([
    'admin' => fn (): User => User::factory()->admin()->create(),
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
]);
