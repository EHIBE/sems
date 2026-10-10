<?php

declare(strict_types=1);

use App\Features\Judging\Contracts\JudgeSeats;
use App\Features\Judging\Models\Queries\EloquentJudgeSeats;
use App\Features\Judging\Tests\Support\JudgingWorld;
use Database\Factories\EventFactory;
use Database\Factories\JudgeAssignmentFactory;
use Illuminate\Support\Facades\DB;

it('is the implementation bound to the contract', function (): void {
    expect(resolve(JudgeSeats::class))->toBeInstanceOf(EloquentJudgeSeats::class);
});

it('names the event of the own active seat', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $seats = resolve(JudgeSeats::class);

    expect($seats->eventIdOf($scene->seat(0)->judgeId, $scene->seat(0)->assignmentId))->toBe($scene->eventId);
    expect($seats->eventIdOf($scene->seat(1)->judgeId, $scene->seat(1)->assignmentId))->toBe($scene->eventId);
});

it('names the event of the seat that was asked for when the judge sits on two events', function (): void {
    $first = JudgingWorld::scene(judges: 1, eventName: 'Hip-hop showdown');
    $second = JudgingWorld::scene(judges: 0, eventName: 'Folk dance');
    $seat = $first->seat();
    $other = JudgeAssignmentFactory::new()->forSetup($second->setupId)->forJudge($seat->judgeId)->createOne();
    $seats = resolve(JudgeSeats::class);

    expect($seats->eventIdOf($seat->judgeId, $seat->assignmentId))->toBe($first->eventId);
    expect($seats->eventIdOf($seat->judgeId, $other->id))->toBe($second->eventId);
});

it('says nothing about the seat of someone else', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $seats = resolve(JudgeSeats::class);

    expect($seats->eventIdOf($scene->seat(1)->judgeId, $scene->seat(0)->assignmentId))->toBeNull();
    expect($seats->eventIdOf($scene->seat(0)->judgeId, $scene->seat(1)->assignmentId))->toBeNull();
});

it('says nothing about a removed seat', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $seat = $scene->seat(1);
    DB::table('judge_assignments')->where('id', $seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);
    $seats = resolve(JudgeSeats::class);

    expect($seats->eventIdOf($seat->judgeId, $seat->assignmentId))->toBeNull();
    expect($seats->eventIdOf($scene->seat(0)->judgeId, $scene->seat(0)->assignmentId))->toBe($scene->eventId);
});

it('says nothing about ids that do not exist', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    $seats = resolve(JudgeSeats::class);

    expect($seats->eventIdOf($seat->judgeId, 999999))->toBeNull();
    expect($seats->eventIdOf(999999, $seat->assignmentId))->toBeNull();
    expect($seats->eventIdOf(999999, 999999))->toBeNull();
    expect($seats->eventIdOf(0, 0))->toBeNull();
    expect($seats->eventIdOf(-1, -1))->toBeNull();
    expect($seats->activeAssignmentIds(999999))->toBe([]);
    expect($seats->activeAssignmentIds(0))->toBe([]);
});

it('lists the active assignments of the event only', function (): void {
    $scene = JudgingWorld::scene(judges: 3);
    $other = JudgingWorld::scene(judges: 2, handlePrefix: 'OTH');
    DB::table('judge_assignments')->where('id', $scene->seat(1)->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);
    $seats = resolve(JudgeSeats::class);

    expect($seats->activeAssignmentIds($scene->eventId))->toBe([$scene->seat(0)->assignmentId, $scene->seat(2)->assignmentId]);
    expect($seats->activeAssignmentIds($other->eventId))->toBe([$other->seat(0)->assignmentId, $other->seat(1)->assignmentId]);
});

it('lists nothing for an event without a judging setup', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $plain = EventFactory::new()->forEdition($scene->editionId)->createOne();
    $seats = resolve(JudgeSeats::class);

    expect($seats->activeAssignmentIds($plain->id))->toBe([]);
});

it('lists nothing for a setup whose judges were all removed', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    DB::table('judge_assignments')->where('judging_setup_id', $scene->setupId)->update(['removed_at' => '2026-12-13 00:00:00']);

    expect(resolve(JudgeSeats::class)->activeAssignmentIds($scene->eventId))->toBe([]);
});

it('lists the assignments in ascending id order whatever the order they were stored in', function (): void {
    $scene = JudgingWorld::scene(judges: 0);
    $judges = JudgingWorld::scene(judges: 3, handlePrefix: 'SRC');
    $factory = JudgeAssignmentFactory::new()->forSetup($scene->setupId);

    $factory->forJudge($judges->seat(0)->judgeId)->createOne(['id' => 9030]);
    $factory->forJudge($judges->seat(1)->judgeId)->createOne(['id' => 9010]);
    $factory->forJudge($judges->seat(2)->judgeId)->createOne(['id' => 9020]);

    expect(resolve(JudgeSeats::class)->activeAssignmentIds($scene->eventId))->toBe([9010, 9020, 9030]);
});

it('reads each answer with one query', function (): void {
    $scene = JudgingWorld::scene(judges: 4);
    $seat = $scene->seat();
    $seats = resolve(JudgeSeats::class);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $seats->eventIdOf($seat->judgeId, $seat->assignmentId);
    $oneSeat = count(DB::getQueryLog());

    DB::flushQueryLog();
    $ids = $seats->activeAssignmentIds($scene->eventId);
    $allSeats = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($ids)->toHaveCount(4);
    expect($oneSeat)->toBe(1);
    expect($allSeats)->toBe(1);
});
