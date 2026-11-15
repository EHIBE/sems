<?php

declare(strict_types=1);

use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\RecordDeductionAction;
use App\Features\Standings\Actions\RemoveDeductionAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\Deliberation;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FailingAuditRecorder;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Database\Factories\TeamFactory;
use Illuminate\Support\Facades\DB;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\assertDatabaseCount;

const DEDUCTION_REASON = 'No formal shoes during the debate.';

const FINALIZE_NOTE = 'COA read every deduction aloud and agreed.';

function deliberationWorld(): StandingsWorld
{
    $world = StandingsWorld::standard();

    foreach ([StandingsWorld::BASKETBALL, StandingsWorld::VOLLEYBALL, StandingsWorld::CHESS] as $eventId) {
        EventFactory::new()->forEdition($world->editionId)->createOne(['id' => $eventId]);
        $world->events->lock($eventId, CarbonImmutable::parse('2026-03-27 10:00:00', 'UTC'));
    }

    foreach (array_keys(Scene::teams()) as $teamId) {
        TeamFactory::new()->createOne(['id' => $teamId]);
    }

    $world->approveExamples();

    return $world;
}

function startedWorld(ActorData $tabulator): StandingsWorld
{
    $world = deliberationWorld();
    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);

    return $world;
}

function deduction(StandingsWorld $world, int $eventId, int $teamId, int $tenths, string $reason = DEDUCTION_REASON): DeductionData
{
    return new DeductionData($world->editionId, $eventId, $teamId, $tenths, $reason);
}

/**
 * @return array<string, int>
 */
function latestTotals(StandingsWorld $world, StandingView $view): array
{
    $standings = resolve(StandingsQuery::class)->latest($world->editionId, $view);
    $totals = [];

    foreach ($standings instanceof StandingsData ? $standings->rows : [] as $row) {
        $totals[$row->teamCode] = $row->totalPointsTenths;
    }

    return $totals;
}

it('starts the deliberation of an active edition whose scored events are all locked', function (): void {
    $world = deliberationWorld();
    $tabulator = Users::actor(Role::Tabulator);

    $deliberation = resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    $audit = AuditLogReader::all('deliberation.started');

    expect($deliberation->status)->toBe(DeliberationStatus::InDeliberation)
        ->and($deliberation->started_by)->toBe($tabulator->id)
        ->and($audit)->toHaveCount(1)
        ->and($audit[0]['subject_type'])->toBe('deliberation')
        ->and($audit[0]['subject_id'])->toBe($deliberation->id)
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['status' => 'in_deliberation']));
});

it('refuses a second start without a second row', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);

    expect(fn (): Deliberation => resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId))
        ->toThrow(DeliberationStateException::class, 'already started');

    assertDatabaseCount('deliberations', 1);
});

it('refuses to start while a scored event is not locked and names the first one', function (): void {
    $world = deliberationWorld();
    $world->events->lock(StandingsWorld::VOLLEYBALL, null);
    $world->events->lock(StandingsWorld::CHESS, null);

    expect(fn (): Deliberation => resolve(StartDeliberationAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId))
        ->toThrow(DeliberationStateException::class, 'Chess is not locked');

    assertDatabaseCount('deliberations', 0);
});

it('refuses to start outside an active edition', function (string $status): void {
    $world = deliberationWorld();
    DB::table('editions')->where('id', $world->editionId)->update(['status' => $status]);

    expect(fn (): Deliberation => resolve(StartDeliberationAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId))
        ->toThrow(DeliberationStateException::class, 'active edition');
})->with(['draft', 'closed']);

it('refuses to start an edition without a scored event', function (): void {
    $editionId = EditionFactory::new()->real()->active()->createOne()->id;

    expect(fn (): Deliberation => resolve(StartDeliberationAction::class)->execute(Users::actor(Role::Tabulator), $editionId))
        ->toThrow(DeliberationStateException::class, 'no scored event');
});

it('records a deduction, audits it and recomputes only the projected standings', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);

    $deduction = resolve(RecordDeductionAction::class)->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::BC, 30, '  '.DEDUCTION_REASON.'  '));
    $audit = AuditLogReader::all('deduction.recorded');

    expect($deduction->reason)->toBe(DEDUCTION_REASON)
        ->and($deduction->recorded_by)->toBe($tabulator->id)
        ->and($audit[0]['subject_type'])->toBe('deduction')
        ->and($audit[0]['reason'])->toBe(DEDUCTION_REASON)
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['event_id' => StandingsWorld::BASKETBALL, 'team_id' => Scene::BC, 'points_tenths' => 30]))
        ->and(latestTotals($world, StandingView::Projected)['BC'])->toBe(240)
        ->and(latestTotals($world, StandingView::Official)['BC'])->toBe(270);
});

it('keeps an html-looking reason as plain text', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);

    $deduction = resolve(RecordDeductionAction::class)->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::BC, 10, '<script>alert(1)</script> late'));

    expect($deduction->reason)->toBe('<script>alert(1)</script> late');
});

it('allows several deductions up to the official points of the team in the event and refuses one more', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);
    $record = resolve(RecordDeductionAction::class);

    $record->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::CEAT, 50));
    $record->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::CEAT, 30));

    expect(fn (): Deduction => $record->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::CEAT, 1)))
        ->toThrow(InvalidDeductionException::class, 'At most 0.0 more points');

    assertDatabaseCount('deductions', 2);
    expect(latestTotals($world, StandingView::Projected)['CEAT'])->toBe(180);
});

it('refuses an invalid deduction', function (int $eventId, int $teamId, int $tenths, string $reason, string $message): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);

    expect(fn (): Deduction => resolve(RecordDeductionAction::class)->execute($tabulator, deduction($world, $eventId, $teamId, $tenths, $reason)))
        ->toThrow(InvalidDeductionException::class, $message);

    assertDatabaseCount('deductions', 0);
})->with([
    'a reason that is too short' => [StandingsWorld::BASKETBALL, Scene::BC, 10, '   short   ', 'at least 10'],
    'a reason that is too long' => [StandingsWorld::BASKETBALL, Scene::BC, 10, str_repeat('a', 501), 'at most 500'],
    'a zero amount' => [StandingsWorld::BASKETBALL, Scene::BC, 0, DEDUCTION_REASON, 'more than 0'],
    'a negative amount' => [StandingsWorld::BASKETBALL, Scene::BC, -10, DEDUCTION_REASON, 'more than 0'],
    'a team with no place in the event' => [StandingsWorld::BASKETBALL, 99, 10, DEDUCTION_REASON, 'no place'],
    'an event of another edition' => [999, Scene::BC, 10, DEDUCTION_REASON, 'no place'],
    'more than the team scored' => [StandingsWorld::CHESS, Scene::CHS, 1, DEDUCTION_REASON, 'At most 0.0'],
]);

it('refuses a deduction before the deliberation starts and after it is finalized', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = deliberationWorld();
    $record = resolve(RecordDeductionAction::class);

    expect(fn (): Deduction => $record->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::BC, 10)))
        ->toThrow(DeliberationStateException::class, 'has not started');

    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, FINALIZE_NOTE);

    expect(fn (): Deduction => $record->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::BC, 10)))
        ->toThrow(DeliberationStateException::class, 'is finalized');

    assertDatabaseCount('deductions', 0);
});

it('removes a deduction softly with who, when and why and restores the projected points', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);
    $recorded = resolve(RecordDeductionAction::class)->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::BC, 30));

    $removed = resolve(RemoveDeductionAction::class)->execute($tabulator, $world->editionId, $recorded->id, 'Recorded against the wrong event.');
    $audit = AuditLogReader::all('deduction.removed');

    expect($removed->isActive())->toBeFalse()
        ->and($removed->removed_by)->toBe($tabulator->id)
        ->and($removed->removal_reason)->toBe('Recorded against the wrong event.')
        ->and($audit[0]['reason'])->toBe('Recorded against the wrong event.')
        ->and(CanonicalJson::of($audit[0]['before']))->toBe(CanonicalJson::of(['event_id' => StandingsWorld::BASKETBALL, 'team_id' => Scene::BC, 'points_tenths' => 30, 'active' => true]))
        ->and(latestTotals($world, StandingView::Projected))->toBe(latestTotals($world, StandingView::Official));

    assertDatabaseCount('deductions', 1);
    expect(fn (): Deduction => resolve(RemoveDeductionAction::class)->execute($tabulator, $world->editionId, $recorded->id, 'Removed a second time.'))
        ->toThrow(InvalidDeductionException::class, 'not an active deduction');
});

it('refuses to remove a deduction of another edition', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);
    $foreign = Deduction::factory()->createOne();

    expect(fn (): Deduction => resolve(RemoveDeductionAction::class)->execute($tabulator, $world->editionId, $foreign->id, 'Not ours to remove at all.'))
        ->toThrow(InvalidDeductionException::class, 'not an active deduction');

    expect($foreign->fresh()?->isActive())->toBeTrue();
});

it('finalizes, audits the note and applies the deductions to the official and released standings', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);
    $world->release(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5], CarbonImmutable::parse('2026-03-27 12:00:00', 'UTC'));

    resolve(RecordDeductionAction::class)->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::BC, 30));
    resolve(RecordDeductionAction::class)->execute($tabulator, deduction($world, StandingsWorld::CHESS, Scene::CEAT, 20));

    $officialBefore = latestTotals($world, StandingView::Official);

    $deliberation = resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, '  '.FINALIZE_NOTE.'  ');
    $audit = AuditLogReader::all('deliberation.finalized');

    expect($deliberation->status)->toBe(DeliberationStatus::Finalized)
        ->and($deliberation->finalized_by)->toBe($tabulator->id)
        ->and($deliberation->finalize_note)->toBe(FINALIZE_NOTE)
        ->and($audit[0]['reason'])->toBe(FINALIZE_NOTE)
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['status' => 'finalized', 'deductions' => 2, 'deducted_tenths' => 50]))
        ->and(latestTotals($world, StandingView::Official))->toMatchArray(['BC' => $officialBefore['BC'] - 30, 'CEAT' => $officialBefore['CEAT'] - 20])
        ->and(latestTotals($world, StandingView::Released))->toMatchArray(['BC' => 70, 'CEAT' => 80])
        ->and(latestTotals($world, StandingView::Projected))->toBe(latestTotals($world, StandingView::Official));

    expect(fn (): Deliberation => resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, FINALIZE_NOTE))
        ->toThrow(DeliberationStateException::class, 'is finalized');
    expect(fn (): bool => $deliberation->fresh()?->update(['finalize_note' => 'Rewritten after the fact by someone.']) ?? false)
        ->toThrow(ImmutableRecordException::class);
});

it('refuses to finalize with a short note, an unlocked event or deductions above the points', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);
    $finalize = resolve(FinalizeDeliberationAction::class);
    resolve(RecordDeductionAction::class)->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::BC, 50));

    expect(fn (): Deliberation => $finalize->execute($tabulator, $world->editionId, 'Too short a note.'))
        ->toThrow(InvalidDeductionException::class, 'at least 20');

    $world->events->lock(StandingsWorld::BASKETBALL, null);
    $world->approve(StandingsWorld::BASKETBALL, [Scene::CEAT => 1, Scene::CEAS => 2, Scene::SHS => 3, Scene::CHS => 4, Scene::BC => 5], versionNumber: 2, corrected: true);

    expect(fn (): Deliberation => $finalize->execute($tabulator, $world->editionId, FINALIZE_NOTE))
        ->toThrow(DeliberationStateException::class, 'Basketball is not locked');

    $world->events->lock(StandingsWorld::BASKETBALL, CarbonImmutable::parse('2026-03-28 10:00:00', 'UTC'));

    expect(fn (): Deliberation => $finalize->execute($tabulator, $world->editionId, FINALIZE_NOTE))
        ->toThrow(DeliberationStateException::class, 'Deductions exceed the official points of: BC in Basketball.');

    expect(Deliberation::query()->sole()->status)->toBe(DeliberationStatus::InDeliberation);
});

it('refuses every deliberation action to a role other than tabulator and audits the refusal', function (string $role, Closure $act): void {
    $world = startedWorld(Users::actor(Role::Tabulator));
    $actor = Users::named($role);

    expect(fn (): mixed => $act($actor, $world))->toThrow(ForbiddenException::class);

    expect(AuditLogReader::all('auth.denied'))->toHaveCount(1)
        ->and(AuditLogReader::all('auth.denied')[0]['reason'])->toBe('standings.deliberate');
    assertDatabaseCount('deductions', 0);
    expect(Deliberation::query()->sole()->status)->toBe(DeliberationStatus::InDeliberation);
})->with(['system', 'judge', 'super_admin', 'admin', 'organizer', 'publication', 'volunteer'])->with([
    'start' => [fn (ActorData $actor, StandingsWorld $world): Deliberation => resolve(StartDeliberationAction::class)->execute($actor, $world->editionId)],
    'record' => [fn (ActorData $actor, StandingsWorld $world): Deduction => resolve(RecordDeductionAction::class)->execute($actor, deduction($world, StandingsWorld::BASKETBALL, Scene::BC, 10))],
    'remove' => [fn (ActorData $actor, StandingsWorld $world): Deduction => resolve(RemoveDeductionAction::class)->execute($actor, $world->editionId, 1, 'Not allowed to remove.')],
    'finalize' => [fn (ActorData $actor, StandingsWorld $world): Deliberation => resolve(FinalizeDeliberationAction::class)->execute($actor, $world->editionId, FINALIZE_NOTE)],
]);

it('rolls back a start when its audit row fails', function (): void {
    $world = deliberationWorld();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn (): Deliberation => resolve(StartDeliberationAction::class)->execute(Users::actor(Role::Tabulator), $world->editionId))
        ->toThrow(RuntimeException::class, 'audit log is unavailable');

    assertDatabaseCount('deliberations', 0);
});

it('rolls back a record, a removal and a finalize when the audit row fails', function (): void {
    $tabulator = Users::actor(Role::Tabulator);
    $world = startedWorld($tabulator);
    $recorded = resolve(RecordDeductionAction::class)->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::BC, 10));
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn (): Deduction => resolve(RecordDeductionAction::class)->execute($tabulator, deduction($world, StandingsWorld::BASKETBALL, Scene::CEAT, 10)))
        ->toThrow(RuntimeException::class, 'audit log is unavailable');
    expect(fn (): Deduction => resolve(RemoveDeductionAction::class)->execute($tabulator, $world->editionId, $recorded->id, 'Recorded by mistake today.'))
        ->toThrow(RuntimeException::class, 'audit log is unavailable');
    expect(fn (): Deliberation => resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, FINALIZE_NOTE))
        ->toThrow(RuntimeException::class, 'audit log is unavailable');

    assertDatabaseCount('deductions', 1);
    expect($recorded->fresh()?->isActive())->toBeTrue()
        ->and(Deliberation::query()->sole()->status)->toBe(DeliberationStatus::InDeliberation);
});
