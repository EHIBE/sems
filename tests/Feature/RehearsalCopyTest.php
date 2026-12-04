<?php

declare(strict_types=1);

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\Models\User;
use App\Features\Editions\Actions\CreateRehearsalEditionAction;
use App\Features\Editions\Actions\ResetRehearsalEditionAction;
use App\Features\Editions\DTOs\CreateRehearsalEditionData;
use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Exceptions\InvalidRehearsalSourceException;
use App\Features\Editions\Models\Edition;
use App\Features\Events\Models\Event;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Standings\Models\Award;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\AwardFactory;
use Database\Factories\CriterionFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\JudgeAssignmentFactory;
use Database\Factories\JudgeFactory;
use Database\Factories\JudgingSetupFactory;
use Database\Factories\PointsTableRowFactory;
use Database\Factories\RoundFactory;
use Database\Factories\TeamFactory;
use Database\Factories\UserFactory;
use Database\Factories\VolunteerAssignmentFactory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\assertDatabaseCount;

function rehearsalOrganizer(): ActorData
{
    $user = UserFactory::new()->organizer()->createOne();

    return new ActorData(ActorKind::User, $user->id, Role::Organizer, $user->name);
}

function rehearsalInput(?int $copyFrom): CreateRehearsalEditionData
{
    return new CreateRehearsalEditionData('Training copy', 2026, CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-05'), 0, $copyFrom);
}

function realEditionWithEvents(): Edition
{
    $edition = EditionFactory::new()->real()->active()->createOne();
    $teams = [TeamFactory::new()->createOne(), TeamFactory::new()->createOne()];
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $judge = JudgeFactory::new()->named('Real Person')->createOne();

    $event = EventFactory::new()->createOne(['edition_id' => $edition->id, 'name' => 'Basketball']);
    $judged = EventFactory::new()->judged()->createOne(['edition_id' => $edition->id, 'name' => 'Talent']);

    foreach ($teams as $team) {
        EventEntryFactory::new()->forEvent($event->id)->forTeam($team->id)->createOne(['participant_names' => 'Real Student']);
    }

    PointsTableRowFactory::new()->forEvent($event->id)->ranked(1, '10.0')->createOne();
    $round = RoundFactory::new()->forEvent($event->id)->createOne();
    VolunteerAssignmentFactory::new()->forEvent($event->id)->forRound($round->id)->forVolunteer($volunteer->id)->primary()->createOne();

    $setup = JudgingSetupFactory::new()->forEvent($judged->id)->createOne();
    CriterionFactory::new()->forSetup($setup->id)->createOne();
    JudgeAssignmentFactory::new()->forSetup($setup->id)->forJudge($judge->id)->createOne();
    AwardFactory::new()->forEvent($event)->createOne();

    return $edition;
}

it('copies the real edition without results and with fake accounts and new PINs', function (): void {
    $source = realEditionWithEvents();
    $realPinHash = JudgeAssignment::query()->firstOrFail()->pin_hash;
    $actor = rehearsalOrganizer();

    $created = resolve(CreateRehearsalEditionAction::class)->execute($actor, rehearsalInput($source->id));

    $copyId = $created->edition->id;
    expect(Event::query()->where('edition_id', $copyId)->pluck('name')->sort()->values()->all())->toBe(['Basketball', 'Talent'])
        ->and(DB::table('event_entries')->whereIn('event_id', Event::query()->where('edition_id', $copyId)->pluck('id'))->count())->toBe(2)
        ->and(DB::table('event_entries')->whereIn('event_id', Event::query()->where('edition_id', $copyId)->pluck('id'))->whereNotNull('participant_names')->count())->toBe(0)
        ->and(DB::table('points_table_rows')->count())->toBe(2)
        ->and(DB::table('rounds')->count())->toBe(2)
        ->and(DB::table('criteria')->count())->toBe(2)
        ->and(Award::query()->where('edition_id', $copyId)->count())->toBe(1)
        ->and(DB::table('result_versions')->count())->toBe(0)
        ->and(DB::table('standing_snapshots')->count())->toBe(0)
        ->and(Event::query()->where('edition_id', $source->id)->count())->toBe(2);

    $volunteer = User::query()->whereIn('id', $created->volunteerUserIds)->firstOrFail();
    expect($created->volunteerUserIds)->toHaveCount(1)
        ->and($volunteer->username)->toStartWith('rehearsal.')
        ->and($volunteer->role)->toBe(Role::Volunteer)
        ->and(DB::table('volunteer_assignments')->where('user_id', $volunteer->id)->count())->toBe(1);

    $copiedAssignment = JudgeAssignment::query()->findOrFail($created->judgeAssignmentIds[0]);
    $vault = resolve(CredentialVault::class);
    $pin = $vault->read(CredentialKey::pin($copiedAssignment->id));
    $password = $vault->read(CredentialKey::password($volunteer->id));
    expect($created->judgeAssignmentIds)->toHaveCount(1)
        ->and($copiedAssignment->pin_hash)->not->toBe($realPinHash)
        ->and($pin?->value)->toMatch('/^\d{6}$/')
        ->and(Hash::check((string) $pin?->value, $copiedAssignment->pin_hash))->toBeTrue()
        ->and($password?->value)->not->toBeNull()
        ->and(DB::table('judges')->where('name', 'Real Person')->count())->toBe(1)
        ->and(DB::table('judges')->where('name', 'like', 'Rehearsal Judge%')->count())->toBe(1)
        ->and(DB::table('audit_log')->where('action', 'rehearsal.copied')->where('edition_id', $copyId)->count())->toBe(1);
});

it('refuses a source that is not the real active edition and changes nothing', function (): void {
    $draft = EditionFactory::new()->real()->draft()->createOne();
    $rehearsal = EditionFactory::new()->rehearsal()->active()->createOne();
    $before = Edition::query()->count();

    foreach ([$draft->id, $rehearsal->id, 99999] as $forged) {
        expect(fn () => resolve(CreateRehearsalEditionAction::class)->execute(rehearsalOrganizer(), rehearsalInput($forged)))
            ->toThrow(InvalidRehearsalSourceException::class);
    }

    assertDatabaseCount('editions', $before);
});

it('copies nothing and creates no account for an actor who may not manage editions', function (): void {
    $source = realEditionWithEvents();
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $actor = new ActorData(ActorKind::User, $volunteer->id, Role::Volunteer, $volunteer->name);
    $users = DB::table('users')->count();

    expect(fn () => resolve(CreateRehearsalEditionAction::class)->execute($actor, rehearsalInput($source->id)))->toThrow(ForbiddenException::class);
    expect(DB::table('users')->count())->toBe($users)
        ->and(Edition::query()->count())->toBe(1);
});

it('rolls the whole copy back when a copier fails', function (): void {
    $source = realEditionWithEvents();
    DB::table('users')->insert(['name' => 'Taken', 'username' => 'rehearsal.e'.($source->id + 1).'.v01', 'password' => 'x', 'role' => 'volunteer', 'active' => true, 'must_change_password' => false, 'created_at' => now(), 'updated_at' => now()]);
    $editions = Edition::query()->count();
    $events = Event::query()->count();

    expect(fn () => resolve(CreateRehearsalEditionAction::class)->execute(rehearsalOrganizer(), rehearsalInput($source->id)))->toThrow(QueryException::class);
    expect(Edition::query()->count())->toBe($editions)
        ->and(Event::query()->count())->toBe($events);
});

it('resets the copy and keeps the structure', function (): void {
    $source = realEditionWithEvents();
    $actor = rehearsalOrganizer();
    $created = resolve(CreateRehearsalEditionAction::class)->execute($actor, rehearsalInput($source->id));

    resolve(ResetRehearsalEditionAction::class)->execute($actor, $created->edition->id);

    expect(Event::query()->where('edition_id', $created->edition->id)->count())->toBe(2)
        ->and(Event::query()->where('edition_id', $source->id)->count())->toBe(2);
});
