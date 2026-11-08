<?php

declare(strict_types=1);

use App\Features\Judging\Contracts\JudgeSeats;
use App\Features\Notifications\Broadcasting\AdminChannel;
use App\Features\Notifications\Broadcasting\ChannelName;
use App\Features\Notifications\Broadcasting\JudgeChannel;
use App\Features\Notifications\Broadcasting\OrganizerChannel;
use App\Features\Notifications\Broadcasting\PublicationChannel;
use App\Features\Notifications\Broadcasting\TabulatorChannel;
use App\Features\Notifications\Broadcasting\UserChannel;
use App\Features\Notifications\Tests\Support\FakeJudgeSeats;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Shared\Authorization\Role;
use App\Shared\Authorization\TokenAbilities;
use Carbon\CarbonImmutable;
use Database\Factories\JudgeAssignmentFactory;
use Database\Factories\JudgeFactory;
use Database\Factories\JudgingSetupFactory;

/**
 * @return array<string, object|null>
 */
function notificationsChannelActors(int $eventId, int $otherEventId): array
{
    $ownJudge = JudgeFactory::new()->createOne();
    $foreignJudge = JudgeFactory::new()->createOne();
    NotificationWorld::seats(
        new FakeJudgeSeats()
            ->seat($ownJudge->id, 501, $eventId)
            ->seat($foreignJudge->id, 502, $otherEventId),
    );

    $ownToken = $ownJudge->createToken('judge', ['judge:event:'.$eventId]);
    $foreignToken = $foreignJudge->createToken('judge', ['judge:event:'.$otherEventId]);

    return [
        'admin' => NotificationWorld::actor(Role::Admin),
        'organizer' => NotificationWorld::actor(Role::Organizer),
        'tabulator' => NotificationWorld::actor(Role::Tabulator),
        'publication' => NotificationWorld::actor(Role::Publication),
        'volunteer' => NotificationWorld::actor(Role::Volunteer),
        'judge of the event' => $ownJudge->withAccessToken($ownToken->accessToken),
        'judge of another event' => $foreignJudge->withAccessToken($foreignToken->accessToken),
        'guest' => null,
    ];
}

/**
 * @param  array<string, object|null>  $actors
 * @return array<string, bool>
 */
function notificationsOnlyAdmits(array $actors, string $admitted): array
{
    $expected = [];

    foreach (array_keys($actors) as $name) {
        $expected[$name] = $name === $admitted;
    }

    return $expected;
}

it('admits only the role of the channel to its edition channel', function (string $channel): void {
    $editionId = NotificationWorld::edition();
    $actors = notificationsChannelActors(NotificationWorld::event($editionId), NotificationWorld::event($editionId, 'Chess'));
    $authoriser = match ($channel) {
        'tabulator' => resolve(TabulatorChannel::class),
        'organizer' => resolve(OrganizerChannel::class),
        default => resolve(PublicationChannel::class),
    };
    $results = [];

    foreach ($actors as $name => $actor) {
        $results[$name] = $authoriser->join($actor, $editionId);
    }

    expect($results)->toBe(notificationsOnlyAdmits($actors, $channel));
})->with(['tabulator', 'organizer', 'publication']);

it('admits only the admin to the global admin channel', function (): void {
    $editionId = NotificationWorld::edition();
    $actors = notificationsChannelActors(NotificationWorld::event($editionId), NotificationWorld::event($editionId, 'Chess'));
    $results = [];

    foreach ($actors as $name => $actor) {
        $results[$name] = resolve(AdminChannel::class)->join($actor);
    }

    expect($results)->toBe(notificationsOnlyAdmits($actors, 'admin'));
});

it('admits a user only to the own user channel', function (): void {
    $volunteer = NotificationWorld::actor(Role::Volunteer);
    $tabulator = NotificationWorld::actor(Role::Tabulator);
    $volunteerId = (int) $volunteer->toActorData()->id;
    $tabulatorId = (int) $tabulator->toActorData()->id;
    $channel = resolve(UserChannel::class);

    expect($channel->join($volunteer, (string) $volunteerId))->toBeTrue();
    expect($channel->join($volunteer, $volunteerId))->toBeTrue();
    expect($channel->join($tabulator, (string) $tabulatorId))->toBeTrue();
    expect($channel->join($volunteer, (string) $tabulatorId))->toBeFalse();
    expect($channel->join($tabulator, (string) $volunteerId))->toBeFalse();
    expect($channel->join(null, (string) $volunteerId))->toBeFalse();
});

it('never admits a judge to a user channel even when the numeric ids are equal', function (): void {
    $judge = NotificationWorld::judgeWithToken(1);
    $id = (int) $judge->toActorData()->id;

    expect(resolve(UserChannel::class)->join($judge, (string) $id))->toBeFalse();
});

it('admits a judge only to the channel of the own assignment with a token of the event of that assignment', function (): void {
    $editionId = NotificationWorld::edition();
    $actors = notificationsChannelActors(NotificationWorld::event($editionId), NotificationWorld::event($editionId, 'Chess'));
    $channel = resolve(JudgeChannel::class);
    $results = [];

    foreach ($actors as $name => $actor) {
        $results[$name] = $channel->join($actor, 501);
    }

    expect($results)->toBe(notificationsOnlyAdmits($actors, 'judge of the event'));
    expect($channel->join($actors['judge of another event'], 502))->toBeTrue();
    expect($channel->join($actors['judge of the event'], 502))->toBeFalse();
    expect($channel->join($actors['judge of the event'], 999))->toBeFalse();
});

it('refuses a judge whose token carries the ability of another event', function (): void {
    $judge = JudgeFactory::new()->createOne();
    NotificationWorld::seats(new FakeJudgeSeats()->seat($judge->id, 801, 70));
    $token = $judge->createToken('judge', ['judge:event:71']);

    expect(resolve(JudgeChannel::class)->join($judge->withAccessToken($token->accessToken), 801))->toBeFalse();
});

it('refuses a judge token that holds the wildcard ability instead of the event ability', function (): void {
    $judge = JudgeFactory::new()->createOne();
    NotificationWorld::seats(new FakeJudgeSeats()->seat($judge->id, 802, 70));
    $token = $judge->createToken('judge', ['*']);

    expect(resolve(JudgeChannel::class)->join($judge->withAccessToken($token->accessToken), 802))->toBeFalse();
});

it('refuses a judge without any token', function (): void {
    $judge = JudgeFactory::new()->createOne();
    NotificationWorld::seats(new FakeJudgeSeats()->seat($judge->id, 803, 70));

    expect(resolve(JudgeChannel::class)->join($judge, 803))->toBeFalse();
});

it('follows the real seats of Judging: an active seat with a token of its event is admitted', function (): void {
    $editionId = NotificationWorld::edition();
    $eventId = NotificationWorld::event($editionId, 'Debate');
    $setup = JudgingSetupFactory::new()->forEvent($eventId)->createOne();
    $judge = JudgeFactory::new()->createOne();
    $other = JudgeFactory::new()->createOne();
    $seat = JudgeAssignmentFactory::new()->forSetup($setup->id)->forJudge($judge->id)->createOne();
    $token = $judge->createToken('judge', [TokenAbilities::judgeEvent($eventId)]);
    $holder = $judge->withAccessToken($token->accessToken);
    $channel = resolve(JudgeChannel::class);

    expect(resolve(JudgeSeats::class)->eventIdOf($judge->id, $seat->id))->toBe($eventId);
    expect($channel->join($holder, $seat->id))->toBeTrue();

    $otherToken = $other->createToken('judge', [TokenAbilities::judgeEvent($eventId)]);

    expect($channel->join($other->withAccessToken($otherToken->accessToken), $seat->id))->toBeFalse();
});

it('refuses a judge whose seat was removed', function (): void {
    $eventId = NotificationWorld::event(NotificationWorld::edition(), 'Debate');
    $setup = JudgingSetupFactory::new()->forEvent($eventId)->createOne();
    $judge = JudgeFactory::new()->createOne();
    $seat = JudgeAssignmentFactory::new()->forSetup($setup->id)->forJudge($judge->id)->removedAt(CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'))->createOne();
    $token = $judge->createToken('judge', [TokenAbilities::judgeEvent($eventId)]);

    expect(resolve(JudgeChannel::class)->join($judge->withAccessToken($token->accessToken), $seat->id))->toBeFalse();
});

it('refuses an edition that does not exist', function (): void {
    NotificationWorld::edition();
    $tabulator = NotificationWorld::actor(Role::Tabulator);

    expect(resolve(TabulatorChannel::class)->join($tabulator, 987654))->toBeFalse();
});

it('never throws on a malformed channel key and answers false', function (string $key): void {
    NotificationWorld::edition();
    $tabulator = NotificationWorld::actor(Role::Tabulator);
    $judge = NotificationWorld::judgeWithToken(1);

    expect(resolve(TabulatorChannel::class)->join($tabulator, $key))->toBeFalse();
    expect(resolve(OrganizerChannel::class)->join($tabulator, $key))->toBeFalse();
    expect(resolve(PublicationChannel::class)->join($tabulator, $key))->toBeFalse();
    expect(resolve(UserChannel::class)->join($tabulator, $key))->toBeFalse();
    expect(resolve(JudgeChannel::class)->join($judge, $key))->toBeFalse();
})->with(['', '0', '-1', 'abc', '1abc', '1.5', ' 1', '99999999999999999999999', '1;DROP TABLE users']);

it('exposes the channel patterns and names of docs/12', function (): void {
    expect(TabulatorChannel::PATTERN)->toBe('role.tabulator.{edition}');
    expect(OrganizerChannel::PATTERN)->toBe('role.organizer.{edition}');
    expect(PublicationChannel::PATTERN)->toBe('role.publication.{edition}');
    expect(AdminChannel::PATTERN)->toBe('role.admin');
    expect(UserChannel::PATTERN)->toBe('user.{id}');
    expect(JudgeChannel::PATTERN)->toBe('judge.{assignment}');
    expect(ChannelName::user(7))->toBe('user.7');
    expect(ChannelName::judge(9))->toBe('judge.9');
});
