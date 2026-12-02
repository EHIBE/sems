<?php

declare(strict_types=1);

use App\Features\Editions\Models\Edition;
use App\Features\Standings\Actions\DeleteAwardAction;
use App\Features\Standings\Actions\SaveAwardAction;
use App\Features\Standings\DTOs\AwardData;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidAwardException;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\Deliberation;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\FailingAuditRecorder;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\AwardFactory;
use Database\Factories\AwardWinnerFactory;
use Database\Factories\DeliberationFactory;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\assertDatabaseCount;

beforeEach(function (): void {
    FrozenClock::at('2026-12-14 04:00:00');
});

function saveAward(StandingsWorld $world, string $title = 'Best Debater', int $tenths = 750, int $eventId = StandingsWorld::CHESS, ?int $awardId = null, ?ActorData $actor = null): Award
{
    return resolve(SaveAwardAction::class)->execute($actor ?? Users::actor(Role::Organizer), new AwardData($world->editionId, $eventId, $title, $tenths), $awardId);
}

function deleteAward(StandingsWorld $world, int $awardId): bool
{
    return resolve(DeleteAwardAction::class)->execute(Users::actor(Role::Organizer), $world->editionId, $awardId);
}

it('creates an award for an event of the edition, trims the title and audits it', function (): void {
    $world = StandingsWorld::forDeliberation();

    $award = saveAward($world, '  Best Debater  ', 750);
    $zero = saveAward($world, 'Best Speaker', 0);
    $audit = AuditLogReader::all('award.created');

    expect($award->title)->toBe('Best Debater')
        ->and($award->points_tenths)->toBe(750)
        ->and($award->active_key)->toBe(StandingsWorld::CHESS.'|best debater')
        ->and($zero->points_tenths)->toBe(0)
        ->and($audit)->toHaveCount(2)
        ->and($audit[0]['subject_type'])->toBe('award')
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['event_id' => StandingsWorld::CHESS, 'title' => 'Best Debater', 'points_tenths' => 750]));
});

it('edits an award without a winner and audits the before and after', function (): void {
    $world = StandingsWorld::forDeliberation();
    $award = saveAward($world);

    $edited = saveAward($world, 'Best Debater', 1000, StandingsWorld::BASKETBALL, $award->id);
    $audit = AuditLogReader::all('award.updated');

    expect($edited->points_tenths)->toBe(1000)
        ->and($edited->event_id)->toBe(StandingsWorld::BASKETBALL)
        ->and(CanonicalJson::of($audit[0]['before']))->toBe(CanonicalJson::of(['event_id' => StandingsWorld::CHESS, 'title' => 'Best Debater', 'points_tenths' => 750]));
});

it('refuses an invalid award input', function (string $title, int $tenths, int $eventId, string $message): void {
    $world = StandingsWorld::forDeliberation();

    expect(fn (): Award => saveAward($world, $title, $tenths, $eventId))->toThrow(InvalidAwardException::class, $message);

    assertDatabaseCount('awards', 0);
})->with([
    'short title' => ['  Ab ', 750, StandingsWorld::CHESS, '3 to 100 characters'],
    'long title' => [str_repeat('a', 101), 750, StandingsWorld::CHESS, '3 to 100 characters'],
    'two lines' => ["Best\nDebater", 750, StandingsWorld::CHESS, 'one line'],
    'control character' => ["Best\u{0007}Debater", 750, StandingsWorld::CHESS, 'one line'],
    'negative points' => ['Best Debater', -1, StandingsWorld::CHESS, '0 to 10000.0 points'],
    'too many points' => ['Best Debater', 100001, StandingsWorld::CHESS, '0 to 10000.0 points'],
    'event of no edition' => ['Best Debater', 750, 999, 'not an event of this edition'],
]);

it('refuses a second open award with the same folded title anywhere in the edition', function (): void {
    $world = StandingsWorld::forDeliberation();
    $first = saveAward($world);

    expect(fn (): Award => saveAward($world, ' best DEBATER '))->toThrow(InvalidAwardException::class, 'already has an award named best DEBATER')
        ->and(fn (): Award => saveAward($world, 'Best Debater', 750, StandingsWorld::BASKETBALL))->toThrow(InvalidAwardException::class, 'already has an award named Best Debater');

    expect(saveAward($world, 'Best Debater', 900, StandingsWorld::CHESS, $first->id)->points_tenths)->toBe(900);
});

it('lets only the organizer manage awards and writes auth denied for everyone else', function (Role $role): void {
    $world = StandingsWorld::forDeliberation();
    $award = AwardFactory::new()->createOne(['edition_id' => $world->editionId, 'event_id' => StandingsWorld::CHESS]);

    expect(fn (): Award => saveAward($world, actor: Users::actor($role)))->toThrow(ForbiddenException::class, 'not allowed to manage awards')
        ->and(fn (): bool => resolve(DeleteAwardAction::class)->execute(Users::actor($role), $world->editionId, $award->id))->toThrow(ForbiddenException::class);

    expect(AuditLogReader::all('auth.denied'))->toHaveCount(2)
        ->and(AuditLogReader::all('auth.denied')[0]['reason'])->toBe('standings.manage_awards');
})->with([Role::Admin, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('refuses the system actor', function (): void {
    $world = StandingsWorld::forDeliberation();

    expect(fn (): Award => saveAward($world, actor: ActorData::system()))->toThrow(ForbiddenException::class);
});

it('deletes an award that never had a winner and archives one that had', function (): void {
    $world = StandingsWorld::forDeliberation();
    $deliberation = DeliberationFactory::new()->createOne(['edition_id' => $world->editionId]);
    $never = saveAward($world, 'Best Speaker', 0);
    $had = saveAward($world);
    AwardWinnerFactory::new()->forAward($had, $deliberation, Scene::BC)->createOne(['removed_at' => now(), 'removed_by' => Users::actor(Role::Tabulator)->id, 'removal_reason' => 'Assigned to the wrong team.']);

    expect(deleteAward($world, $never->id))->toBeFalse()
        ->and(deleteAward($world, $had->id))->toBeTrue()
        ->and(Award::query()->find($never->id))->toBeNull()
        ->and($had->fresh()?->isArchived())->toBeTrue()
        ->and($had->fresh()?->active_key)->toBeNull()
        ->and(AuditLogReader::all('award.deleted'))->toHaveCount(1)
        ->and(AuditLogReader::all('award.archived'))->toHaveCount(1)
        ->and(fn (): Award => saveAward($world, awardId: $had->id))->toThrow(InvalidAwardException::class, 'not an open award')
        ->and(saveAward($world)->id)->not->toBe($had->id);
});

it('locks an award with an active winner, after finalize and in a closed edition', function (): void {
    $world = StandingsWorld::forDeliberation();
    $deliberation = DeliberationFactory::new()->createOne(['edition_id' => $world->editionId]);
    $won = saveAward($world);
    $open = saveAward($world, 'Best Speaker', 0);
    AwardWinnerFactory::new()->forAward($won, $deliberation, Scene::BC)->createOne();

    expect(fn (): Award => saveAward($world, 'Best Debater', 2000, awardId: $won->id))->toThrow(DeliberationStateException::class, 'Best Debater has a winner')
        ->and(fn (): bool => deleteAward($world, $won->id))->toThrow(DeliberationStateException::class, 'Best Debater has a winner');

    Deliberation::query()->whereKey($deliberation->id)->update(['status' => DeliberationStatus::Finalized]);

    expect(fn (): Award => saveAward($world, 'Best Speaker', 50, awardId: $open->id))->toThrow(DeliberationStateException::class, 'Its awards can no longer change')
        ->and(fn (): Award => saveAward($world, 'Best Anchor'))->toThrow(DeliberationStateException::class);

    Deliberation::query()->whereKey($deliberation->id)->update(['status' => DeliberationStatus::InDeliberation]);
    Edition::query()->whereKey($world->editionId)->update(['status' => 'closed']);

    expect(fn (): bool => deleteAward($world, $open->id))->toThrow(DeliberationStateException::class)
        ->and($won->fresh()->points_tenths ?? 0)->toBe(750);
});

it('rolls the award back when its audit row fails', function (): void {
    $world = StandingsWorld::forDeliberation();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn (): Award => saveAward($world))->toThrow(RuntimeException::class, 'audit log is unavailable');

    assertDatabaseCount('awards', 0);
});

it('saves an award of the whole edition and the extra places with their points', function (): void {
    $world = StandingsWorld::forDeliberation();

    $award = resolve(SaveAwardAction::class)->execute(Users::actor(Role::Organizer), new AwardData($world->editionId, null, 'Hiyas Special Award', 2500, [2250, 2000, 1750]));

    expect($award->event_id)->toBeNull()
        ->and($award->active_key)->toBe('edition '.$world->editionId.'|hiyas special award')
        ->and($award->places->pluck('points_tenths', 'place')->all())->toBe([2 => 2250, 3 => 2000, 4 => 1750])
        ->and(AuditLogReader::all('award.created')[0]['after'])->toMatchArray(['event_id' => null, 'place_points_tenths' => [2250, 2000, 1750]]);
});

it('refuses places whose points rise or that go past five places', function (int ...$places): void {
    $world = StandingsWorld::forDeliberation();

    expect(fn (): Award => resolve(SaveAwardAction::class)->execute(Users::actor(Role::Organizer), new AwardData($world->editionId, StandingsWorld::CHESS, 'Best Advocacy', 2500, array_values($places))))
        ->toThrow(InvalidAwardException::class, 'from 1 to 5 places');

    assertDatabaseCount('awards', 0);
})->with([
    'a lower place with more points' => [2250, 2300],
    'more than five places' => [2400, 2300, 2200, 2100, 2000],
]);
