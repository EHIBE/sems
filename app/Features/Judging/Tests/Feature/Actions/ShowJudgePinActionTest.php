<?php

declare(strict_types=1);

use App\Features\Judging\Actions\AssignJudgeAction;
use App\Features\Judging\Actions\RemoveJudgeAssignmentAction;
use App\Features\Judging\Actions\ResetJudgePinAction;
use App\Features\Judging\Actions\ShowJudgePinAction;
use App\Features\Judging\DTOs\AssignJudgeData;
use App\Features\Judging\DTOs\ShownPinData;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

function pinOpener(string $who, ActorData $issuer): ActorData
{
    return match ($who) {
        'issuer viewed as' => $issuer->impersonatedBy(JudgingWorld::user(Role::SuperAdmin)->id),
        'another organizer' => JudgingWorld::user(Role::Organizer),
        'tabulator' => JudgingWorld::user(Role::Tabulator),
        default => JudgingWorld::user(Role::Publication),
    };
}

function showPin(ActorData $actor, int $assignmentId, string $panelId): ?ShownPinData
{
    return resolve(ShowJudgePinAction::class)->execute($actor, $assignmentId, $panelId);
}

it('lets the organizer who assigned the judge reopen the pin card and records the view without the pin', function (): void {
    $scene = JudgingWorld::scene(judges: 0, eventName: 'Folk dance');
    $organizer = JudgingWorld::user(Role::Organizer);
    $issued = resolve(AssignJudgeAction::class)->execute($organizer, new AssignJudgeData($scene->eventId, 'HYS-J09', 'Judge Reyes', 'Cultural office'));

    JudgingWorld::freezeClock('2026-12-14 06:29:59');
    $shown = showPin($organizer, $issued->assignmentId, 'organizer');

    expect($shown?->issued->pin)->toBe($issued->pin)
        ->and($shown?->issued->handle)->toBe('HYS-J09')
        ->and($shown?->issued->name)->toBe('Judge Reyes')
        ->and($shown?->issued->eventName)->toBe('Folk dance')
        ->and($shown?->expiresAt->toIso8601String())->toBe('2026-12-14T06:30:00+00:00');

    $rows = AuditRows::all('credential.viewed');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($organizer->id)
        ->and($rows[0]['subject_type'])->toBe('judge_assignment')
        ->and($rows[0]['subject_id'])->toBe($issued->assignmentId)
        ->and($rows[0]['edition_id'])->toBe($scene->editionId)
        ->and(AuditRows::dump())->not->toContain($issued->pin);
});

it('answers nothing once the 30 minutes are over', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $organizer = JudgingWorld::user(Role::Organizer);
    resolve(ResetJudgePinAction::class)->execute($organizer, $scene->seat()->assignmentId);

    JudgingWorld::freezeClock('2026-12-14 06:30:00');

    expect(showPin($organizer, $scene->seat()->assignmentId, 'organizer'))->toBeNull()
        ->and(AuditRows::count('credential.viewed'))->toBe(0);
});

it('refuses another organizer, a View as session and a role without the judge setup', function (string $opener, string $panelId): void {
    $scene = JudgingWorld::scene(judges: 1);
    $organizer = JudgingWorld::user(Role::Organizer);
    $issued = resolve(ResetJudgePinAction::class)->execute($organizer, $scene->seat()->assignmentId);
    $actor = pinOpener($opener, $organizer);

    expect(fn (): ?ShownPinData => showPin($actor, $issued->assignmentId, $panelId))->toThrow(ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1)
        ->and($denied[0]['actor_id'])->toBe($actor->id)
        ->and($denied[0]['subject_id'])->toBe($issued->assignmentId)
        ->and($denied[0]['reason'])->toBe('judging.manage_setup')
        ->and(AuditRows::count('credential.viewed'))->toBe(0);
})->with([
    'another organizer' => ['another organizer', 'organizer'],
    'the issuer in a View as session' => ['issuer viewed as', 'organizer'],
    'the tabulator' => ['tabulator', 'tabulator'],
    'publication staff' => ['publication', 'publication'],
]);

it('lets an administrator and a super administrator open the pin from the Admin panel', function (Role $role): void {
    $scene = JudgingWorld::scene(judges: 1);
    $issued = resolve(ResetJudgePinAction::class)->execute(JudgingWorld::user(Role::Organizer), $scene->seat()->assignmentId);

    expect(showPin(JudgingWorld::user($role), $issued->assignmentId, 'admin')?->issued->pin)->toBe($issued->pin);
})->with([
    'admin' => [Role::Admin],
    'super administrator' => [Role::SuperAdmin],
]);

it('keeps only the newest pin after a second reset', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $organizer = JudgingWorld::user(Role::Organizer);
    resolve(ResetJudgePinAction::class)->execute($organizer, $scene->seat()->assignmentId);
    $second = resolve(ResetJudgePinAction::class)->execute($organizer, $scene->seat()->assignmentId);

    expect(showPin($organizer, $scene->seat()->assignmentId, 'organizer')?->issued->pin)->toBe($second->pin);
});

it('clears the pin when the judge is removed', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $organizer = JudgingWorld::user(Role::Organizer);
    resolve(ResetJudgePinAction::class)->execute($organizer, $scene->seat()->assignmentId);

    resolve(RemoveJudgeAssignmentAction::class)->execute($organizer, $scene->seat()->assignmentId);

    expect(showPin($organizer, $scene->seat()->assignmentId, 'organizer'))->toBeNull();
});
