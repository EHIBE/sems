<?php

declare(strict_types=1);

use App\Features\Judging\Contracts\JudgeSeats;
use App\Features\Notifications\Broadcasting\ChannelName;
use App\Features\Notifications\Broadcasting\CoaChannel;
use App\Features\Notifications\Broadcasting\JpgChannel;
use App\Features\Notifications\Broadcasting\JudgeChannel;
use App\Features\Notifications\Broadcasting\SsgChannel;
use App\Features\Notifications\Broadcasting\TvpChannel;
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
        'jpg' => NotificationWorld::actor(Role::JpgAdmin),
        'ssg' => NotificationWorld::actor(Role::SsgOfficer),
        'coa' => NotificationWorld::actor(Role::CoaMember),
        'tvp' => NotificationWorld::actor(Role::TvpStaff),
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
        'coa' => resolve(CoaChannel::class),
        'ssg' => resolve(SsgChannel::class),
        default => resolve(TvpChannel::class),
    };
    $results = [];

    foreach ($actors as $name => $actor) {
        $results[$name] = $authoriser->join($actor, $editionId);
    }

    expect($results)->toBe(notificationsOnlyAdmits($actors, $channel));
})->with(['coa', 'ssg', 'tvp']);

it('admits only the jpg administrator to the global jpg channel', function (): void {
    $editionId = NotificationWorld::edition();
    $actors = notificationsChannelActors(NotificationWorld::event($editionId), NotificationWorld::event($editionId, 'Chess'));
    $results = [];

    foreach ($actors as $name => $actor) {
        $results[$name] = resolve(JpgChannel::class)->join($actor);
    }

    expect($results)->toBe(notificationsOnlyAdmits($actors, 'jpg'));
});

it('admits a user only to the own user channel', function (): void {
    $volunteer = NotificationWorld::actor(Role::Volunteer);
    $coa = NotificationWorld::actor(Role::CoaMember);
    $volunteerId = (int) $volunteer->toActorData()->id;
    $coaId = (int) $coa->toActorData()->id;
    $channel = resolve(UserChannel::class);

    expect($channel->join($volunteer, (string) $volunteerId))->toBeTrue();
    expect($channel->join($volunteer, $volunteerId))->toBeTrue();
    expect($channel->join($coa, (string) $coaId))->toBeTrue();
    expect($channel->join($volunteer, (string) $coaId))->toBeFalse();
    expect($channel->join($coa, (string) $volunteerId))->toBeFalse();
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
    $coa = NotificationWorld::actor(Role::CoaMember);

    expect(resolve(CoaChannel::class)->join($coa, 987654))->toBeFalse();
});

it('never throws on a malformed channel key and answers false', function (string $key): void {
    NotificationWorld::edition();
    $coa = NotificationWorld::actor(Role::CoaMember);
    $judge = NotificationWorld::judgeWithToken(1);

    expect(resolve(CoaChannel::class)->join($coa, $key))->toBeFalse();
    expect(resolve(SsgChannel::class)->join($coa, $key))->toBeFalse();
    expect(resolve(TvpChannel::class)->join($coa, $key))->toBeFalse();
    expect(resolve(UserChannel::class)->join($coa, $key))->toBeFalse();
    expect(resolve(JudgeChannel::class)->join($judge, $key))->toBeFalse();
})->with(['', '0', '-1', 'abc', '1abc', '1.5', ' 1', '99999999999999999999999', '1;DROP TABLE users']);

it('exposes the channel patterns and names of docs/12', function (): void {
    expect(CoaChannel::PATTERN)->toBe('role.coa.{edition}');
    expect(SsgChannel::PATTERN)->toBe('role.ssg.{edition}');
    expect(TvpChannel::PATTERN)->toBe('role.tvp.{edition}');
    expect(JpgChannel::PATTERN)->toBe('role.jpg');
    expect(UserChannel::PATTERN)->toBe('user.{id}');
    expect(JudgeChannel::PATTERN)->toBe('judge.{assignment}');
    expect(ChannelName::user(7))->toBe('user.7');
    expect(ChannelName::judge(9))->toBe('judge.9');
});
