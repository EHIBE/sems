<?php

declare(strict_types=1);

use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Events\JudgedEventSaved;
use App\Features\Events\Exceptions\DuplicateEventNameException;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Exceptions\PointsTableLockedException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Tests\Support\EventInputs;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FailingAuditRecorder;
use App\Features\Events\Tests\Support\FakeEventResultGuard;
use App\Features\Events\Tests\Support\RecordingEventResultGuard;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Database\Factories\CategoryFactory;
use Database\Factories\EditionCategoryWeightFactory;
use Database\Factories\EventFactory;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event as EventFacade;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('creates an event in the edition with one entry per team and audits it', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $actor = Support::actor(Role::Organizer);
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    $teams = TeamFactory::new()->createMany(3);

    $saved = app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id, releaseDelay: 30));

    expect($saved->name)->toBe('Basketball')
        ->and($saved->editionId)->toBe($edition->id)
        ->and($saved->categoryName)->toBe('Sports')
        ->and($saved->scoringFormat)->toBe(ScoringFormat::RankPoints)
        ->and($saved->releaseDelayOverride)->toBe(30)
        ->and($saved->officialVersionId)->toBeNull()
        ->and($saved->isLocked())->toBeFalse();

    assertDatabaseHas('events', ['id' => $saved->id, 'edition_id' => $edition->id, 'category_id' => $category->id, 'name' => 'Basketball']);
    expect(EventEntry::query()->where('event_id', $saved->id)->pluck('team_id')->sort()->values()->all())
        ->toBe($teams->pluck('id')->sort()->values()->all());

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.created')
        ->and($audit[0]['actor_id'])->toBe($actor->id)
        ->and($audit[0]['subject_type'])->toBe('event')
        ->and($audit[0]['subject_id'])->toBe($saved->id)
        ->and($audit[0]['edition_id'])->toBe($edition->id)
        ->and($audit[0]['before'])->toBeNull()
        ->and($audit[0]['after'])->toMatchArray(['name' => 'Basketball', 'scoring_format' => 'rank_points', 'is_scored' => true, 'release_delay_override' => 30]);
});

it('flags the saved event by the kind of its edition when it creates, updates and restores', function (EditionKind $kind, bool $expected): void {
    $edition = Support::edition($kind, EditionStatus::Draft);
    Support::useEdition($edition);
    $actor = Support::actor(Role::Organizer);
    $category = CategoryFactory::new()->createOne();

    $created = app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id));
    $updated = app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id, 'Basketball', $created->id, releaseDelay: 10));
    $unchanged = app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id, 'Basketball', $created->id, releaseDelay: 10));
    Event::query()->findOrFail($created->id)->delete();
    $restored = app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id));

    expect($created->editionIsRehearsal)->toBe($expected)
        ->and($updated->editionIsRehearsal)->toBe($expected)
        ->and($unchanged->editionIsRehearsal)->toBe($expected)
        ->and($restored->editionIsRehearsal)->toBe($expected);
})->with([
    'a real edition' => [EditionKind::Real, false],
    'a rehearsal edition' => [EditionKind::Rehearsal, true],
]);

it('lets an SSG officer and a JPG admin create an event', function (Role $role): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $saved = app(SaveEventAction::class)->execute(Support::actor($role), EventInputs::event($edition->id, $category->id));

    assertDatabaseHas('events', ['id' => $saved->id]);
})->with([
    'organizer' => Role::Organizer,
    'admin' => Role::Admin,
]);

it('refuses every other role and audits the denied attempt', function (Role $role): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $actor = Support::actor($role);

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('events', 0);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['actor_id'])->toBe($actor->id)
        ->and($audit[0]['subject_type'])->toBe('event')
        ->and($audit[0]['reason'])->toBe('events.save');
})->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('refuses a system actor and a judge actor', function (ActorData $actor): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('events', 0);
})->with([
    'system' => ActorData::system(),
    'judge' => fn (): ActorData => new ActorData(ActorKind::Judge, 1, null, 'HYS-J03'),
]);

it('trims the event name', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $saved = app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, '  Badminton  '));

    expect($saved->name)->toBe('Badminton');
});

it('rejects an invalid input without writing anything', function (Closure $input, string $field): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $actor = Support::actor(Role::Organizer);

    /** @var SaveEventData $data */
    $data = $input($edition->id, $category->id);

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute($actor, $data);

    $exception = Thrown::by($attempt, EventValidationException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemExtensions())->toHaveKey('errors.'.$field);
    assertDatabaseCount('events', 0);
    expect(Support::audit())->toBe([]);
})->with([
    'blank name' => [fn (int $edition, int $category): SaveEventData => EventInputs::event($edition, $category, '   '), 'name'],
    'too long name' => [fn (int $edition, int $category): SaveEventData => EventInputs::event($edition, $category, str_repeat('a', 256)), 'name'],
    'unknown category' => [fn (int $edition, int $category): SaveEventData => EventInputs::event($edition, $category + 999), 'category_id'],
    'unknown edition' => [fn (int $edition, int $category): SaveEventData => EventInputs::event($edition + 999, $category), 'edition_id'],
    'negative release delay' => [fn (int $edition, int $category): SaveEventData => EventInputs::event($edition, $category, releaseDelay: -1), 'release_delay_override'],
    'oversized release delay' => [fn (int $edition, int $category): SaveEventData => EventInputs::event($edition, $category, releaseDelay: 65536), 'release_delay_override'],
]);

it('refuses a duplicate event name in the same edition with the validation message', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Basketball']);

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id));

    $exception = Thrown::by($attempt, DuplicateEventNameException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('An event with this name already exists in this edition.')
        ->and($exception->problemExtensions())->toBe(['errors' => ['name' => ['An event with this name already exists in this edition.']]]);
    assertDatabaseCount('events', 1);
});

it('accepts the same event name in another edition', function (): void {
    $first = Support::edition(name: 'First');
    $second = Support::edition(name: 'Second');
    Support::useEdition($first, $second);
    $category = CategoryFactory::new()->createOne();
    Event::factory()->forEdition($first->id)->inCategory($category->id)->create(['name' => 'Basketball']);

    $saved = app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($second->id, $category->id));

    expect($saved->editionId)->toBe($second->id);
    assertDatabaseCount('events', 2);
});

it('restores a deleted event with the same name instead of failing', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $deleted = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Basketball']);
    $deleted->delete();

    $saved = app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, format: ScoringFormat::Rubric));

    expect($saved->id)->toBe($deleted->id)
        ->and($saved->scoringFormat)->toBe(ScoringFormat::Rubric);
    assertDatabaseCount('events', 1);
    expect(Event::query()->count())->toBe(1);

    $audit = Support::audit('event.created');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['after'])->toMatchArray(['restored' => true]);
});

it('updates an event and audits only the changed fields with their previous values', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Basketball']);

    $saved = app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, releaseDelay: 45),
    );

    expect($saved->releaseDelayOverride)->toBe(45);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.updated')
        ->and($audit[0]['subject_id'])->toBe($event->id)
        ->and($audit[0]['before'])->toBe(['release_delay_override' => null])
        ->and($audit[0]['after'])->toBe(['release_delay_override' => 45]);
});

it('writes and audits nothing when the input equals the stored values', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Basketball']);

    $saved = app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Basketball', $event->id),
    );

    expect($saved->id)->toBe($event->id)
        ->and(Support::audit())->toBe([]);
});

it('does not seed entries again when an event is updated', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    TeamFactory::new()->count(2)->create();
    $actor = Support::actor(Role::Organizer);
    $saved = app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id));

    app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id, 'Basketball (Men)', $saved->id));

    expect(EventEntry::query()->where('event_id', $saved->id)->count())->toBe(2);
});

it('reports an unknown event as not found', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, id: 999));

    expect($attempt)->toThrow(ModelNotFoundException::class);
});

it('refuses to change the scoring format once a result is approved', function (Closure $lock): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    /** @var EventFactory $factory */
    $factory = $lock(Event::factory()->forEdition($edition->id)->inCategory($category->id));
    $event = $factory->createOne(['name' => 'Basketball']);

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, ScoringFormat::Rubric),
    );

    $exception = Thrown::by($attempt, PointsTableLockedException::class);

    expect($exception->problemDetail())->toBe('Result already approved');
    expect(Event::query()->findOrFail($event->id)->scoring_format)->toBe(ScoringFormat::RankPoints);
    expect(Support::audit())->toBe([]);
})->with([
    'official version' => [fn (EventFactory $factory): EventFactory => $factory->afterCreating(function (Event $event): void {
        $event->forceFill(['official_version_id' => Support::resultVersion($event->id)])->save();
    })],
    'locked event' => [fn (EventFactory $factory): EventFactory => $factory->locked()],
]);

it('still lets an approved event change fields other than the scoring format', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->locked()->create(['name' => 'Basketball']);

    $saved = app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, releaseDelay: 15),
    );

    expect($saved->releaseDelayOverride)->toBe(15);
});

it('refuses to change a scoring policy field once a result is approved', function (string $field, string $lock): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $factory = Event::factory()->forEdition($edition->id)->inCategory($category->id);
    $event = ($lock === 'locked' ? $factory->locked() : $factory)->createOne(['name' => 'Basketball']);

    if ($lock === 'official') {
        $event->forceFill(['official_version_id' => Support::resultVersion($event->id)])->save();
    }

    $input = match ($field) {
        'tie_policy' => EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, tiePolicy: TiePolicy::ShareHigher),
        'forfeit_policy' => EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, forfeitPolicy: ForfeitPolicy::KeepRank),
        'round_rule' => EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, roundRule: RoundRule::LastRoundOnly),
        'one_place_per_college' => EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, onePlacePerCollege: true),
        default => EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, judged: true),
    };

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), $input);

    $exception = Thrown::by($attempt, PointsTableLockedException::class);

    expect($exception->problemDetail())->toBe('Result already approved')
        ->and($exception->problemType())->toBe(ProblemType::Forbidden);

    $stored = Event::query()->findOrFail($event->id);

    expect($stored->tie_policy)->toBe(TiePolicy::Average)
        ->and($stored->forfeit_policy)->toBe(ForfeitPolicy::CloseGap)
        ->and($stored->round_rule)->toBe(RoundRule::None)
        ->and($stored->is_judged)->toBeFalse()
        ->and($stored->one_place_per_college)->toBeFalse();
    expect(Support::audit())->toBe([]);
})->with([
    'college rule of an event with an official version' => ['one_place_per_college', 'official'],
    'tie policy of a locked event' => ['tie_policy', 'locked'],
    'forfeit policy of a locked event' => ['forfeit_policy', 'locked'],
    'round rule of a locked event' => ['round_rule', 'locked'],
    'judged flag of a locked event' => ['is_judged', 'locked'],
    'tie policy of an event with an official version' => ['tie_policy', 'official'],
    'judged flag of an event with an official version' => ['is_judged', 'official'],
]);

it('lets the policy fields change while no result is approved yet', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Basketball']);
    Support::resultVersion($event->id);

    $saved = app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, tiePolicy: TiePolicy::ShareLower, forfeitPolicy: ForfeitPolicy::KeepRank, roundRule: RoundRule::SumOfRoundScores),
    );

    expect($saved->tiePolicy)->toBe(TiePolicy::ShareLower)
        ->and($saved->forfeitPolicy)->toBe(ForfeitPolicy::KeepRank)
        ->and($saved->roundRule)->toBe(RoundRule::SumOfRoundScores);
});

it('refuses to switch an event between judged and not judged once it has a result version', function (bool $storedJudged): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Dance', 'is_judged' => $storedJudged]);
    Support::resultVersion($event->id);

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Dance', $event->id, judged: ! $storedJudged),
    );

    $exception = Thrown::by($attempt, EventHasResultsException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This event has results, so it can no longer be switched between judged and not judged.')
        ->and($exception->problemExtensions())->toBe(['event_id' => $event->id]);
    expect(Event::query()->findOrFail($event->id)->is_judged)->toBe($storedJudged);
    expect(Support::audit())->toBe([]);
})->with([true, false]);

it('saves the competition format apart from the scoring format and audits it', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $saved = app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, competition: CompetitionFormat::DoubleElimination));

    expect($saved->competitionFormat)->toBe(CompetitionFormat::DoubleElimination)
        ->and($saved->scoringFormat)->toBe(ScoringFormat::RankPoints)
        ->and(Event::query()->findOrFail($saved->id)->competition_format)->toBe(CompetitionFormat::DoubleElimination);
    expect(json_encode(Support::audit()))->toContain('"competition_format":"double_elimination"');
});

it('refuses a generated competition format on a judged event', function (CompetitionFormat $format): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $exception = Thrown::by(
        fn (): mixed => app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, judged: true, competition: $format)),
        EventValidationException::class,
    );

    expect($exception->problemDetail())->toBe('A judged event ranks its whole field, so its competition format is Final ranking only.');
    assertDatabaseCount('events', 0);
})->with([CompetitionFormat::RoundRobin, CompetitionFormat::SingleElimination, CompetitionFormat::DoubleElimination]);

it('refuses to change the competition format once the event has a result version', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Chess']);
    Support::resultVersion($event->id);

    $exception = Thrown::by(
        fn (): mixed => app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, 'Chess', $event->id, competition: CompetitionFormat::RoundRobin)),
        EventHasResultsException::class,
    );

    expect($exception->problemDetail())->toBe('This event has results, so its competition format can no longer change.');
    expect(Event::query()->findOrFail($event->id)->competition_format)->toBe(CompetitionFormat::FinalRankingOnly);
    expect(Support::audit())->toBe([]);
});

it('saves the match settings and the college rule and audits them', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $match = new MatchSettingsData(hasGrandFinalReset: false, periodCount: 3, finalPeriodCount: 5, periodLabel: 'Set', extraPeriodLabel: 'Golden set', periodWinnerRule: PeriodWinnerRule::MostPeriodsWon);

    $saved = app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, competition: CompetitionFormat::DoubleElimination, match: $match, onePlacePerCollege: true));

    expect($saved->match)->toEqual($match)
        ->and($saved->isOnePlacePerCollege)->toBeTrue()
        ->and(Event::query()->findOrFail($saved->id)->toData('', false)->match)->toEqual($match);
    expect(json_encode(Support::audit()))->toContain('"has_grand_final_reset":false')
        ->toContain('"period_count":3')
        ->toContain('"final_period_count":5')
        ->toContain('"period_label":"Set"')
        ->toContain('"one_place_per_college":true');
});

it('defaults to a Grand Final Reset, no periods and no college rule', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $saved = app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id));

    expect($saved->match)->toEqual(new MatchSettingsData)
        ->and($saved->match->hasPeriods())->toBeFalse()
        ->and($saved->isOnePlacePerCollege)->toBeFalse();
});

it('drops the final count and the labels when an event has no periods', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $saved = app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, match: new MatchSettingsData(periodCount: 0, finalPeriodCount: 4, periodLabel: 'Set', extraPeriodLabel: 'Overtime')));

    expect($saved->match)->toEqual(new MatchSettingsData);
});

it('refuses period settings out of range or with a bad label', function (MatchSettingsData $match, string $field): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $exception = Thrown::by(
        fn (): mixed => app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, match: $match)),
        EventValidationException::class,
    );

    expect($exception->problemExtensions()['errors'] ?? [])->toHaveKey($field);
    assertDatabaseCount('events', 0);
})->with([
    'ten periods' => [new MatchSettingsData(periodCount: 10, finalPeriodCount: 3, periodLabel: 'Set'), 'period_count'],
    'negative periods' => [new MatchSettingsData(periodCount: -1), 'period_count'],
    'no final count' => [new MatchSettingsData(periodCount: 3, finalPeriodCount: 0, periodLabel: 'Set'), 'final_period_count'],
    'ten final periods' => [new MatchSettingsData(periodCount: 3, finalPeriodCount: 10, periodLabel: 'Set'), 'final_period_count'],
    'no label' => [new MatchSettingsData(periodCount: 3, finalPeriodCount: 3), 'period_label'],
    'long label' => [new MatchSettingsData(periodCount: 3, finalPeriodCount: 3, periodLabel: str_repeat('a', 21)), 'period_label'],
    'markup in the label' => [new MatchSettingsData(periodCount: 3, finalPeriodCount: 3, periodLabel: '<b>Set</b>'), 'period_label'],
    'markup in the extra label' => [new MatchSettingsData(periodCount: 3, finalPeriodCount: 3, periodLabel: 'Set', extraPeriodLabel: '<script>'), 'extra_period_label'],
]);

it('refuses to change the reset or the periods once the event has a result version', function (MatchSettingsData $match): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Volleyball']);
    Support::resultVersion($event->id);

    $exception = Thrown::by(
        fn (): mixed => app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, 'Volleyball', $event->id, match: $match)),
        EventHasResultsException::class,
    );

    expect($exception->problemDetail())->toBe('This event has results, so its Grand Final Reset and period settings can no longer change.');
    expect(Event::query()->findOrFail($event->id)->toData('', false)->match)->toEqual(new MatchSettingsData);
    expect(Support::audit())->toBe([]);
})->with([
    'reset off' => [new MatchSettingsData(hasGrandFinalReset: false)],
    'periods' => [new MatchSettingsData(periodCount: 3, finalPeriodCount: 5, periodLabel: 'Set')],
    'winner rule' => [new MatchSettingsData(periodWinnerRule: PeriodWinnerRule::HighestTotal)],
]);

it('reads the match settings and the college rule from the form', function (): void {
    $data = SaveEventData::fromForm([
        'category_id' => '1',
        'name' => 'Pickleball',
        'scoring_format' => 'rank_points',
        'tie_policy' => 'average',
        'forfeit_policy' => 'close_gap',
        'round_rule' => 'none',
        'has_grand_final_reset' => false,
        'period_count' => '4',
        'final_period_count' => '4',
        'period_label' => ' Game ',
        'extra_period_label' => '',
        'period_winner_rule' => 'highest_total',
        'one_place_per_college' => true,
    ]);

    expect($data->match)->toEqual(new MatchSettingsData(hasGrandFinalReset: false, periodCount: 4, finalPeriodCount: 4, periodLabel: 'Game', periodWinnerRule: PeriodWinnerRule::HighestTotal))
        ->and($data->isOnePlacePerCollege)->toBeTrue();
    expect(fn (): SaveEventData => SaveEventData::fromForm(['name' => 'Chess', 'scoring_format' => 'rank_points', 'tie_policy' => 'average', 'forfeit_policy' => 'close_gap', 'round_rule' => 'none', 'period_winner_rule' => 'coin_toss']))
        ->toThrow(EventValidationException::class, 'The period winner rule is not valid.');
});

it('refuses the judged switch when the result guard reports a result and saves it when none exists', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Dance']);
    $input = EventInputs::event($edition->id, $category->id, 'Dance', $event->id, judged: true);

    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    expect(fn (): mixed => app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), $input))->toThrow(EventHasResultsException::class);

    app()->instance(EventResultGuard::class, new FakeEventResultGuard(false));
    $saved = app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), $input);

    expect($saved->isJudged)->toBeTrue();
});

it('does not ask the result guard when the judged flag stays as it is', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Dance']);
    $guard = new RecordingEventResultGuard;
    app()->instance(EventResultGuard::class, $guard);

    app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id, 'Dance', $event->id, releaseDelay: 20));

    expect($guard->asked)->toBe([]);
});

it('refuses to mark an event as not scored while it has a points table', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Basketball']);
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Basketball', $event->id, scored: false),
    );

    $exception = Thrown::by($attempt, EventValidationException::class);

    expect($exception->problemExtensions())->toHaveKey('errors.is_scored');
    expect(Event::query()->findOrFail($event->id)->is_scored)->toBeTrue();
});

it('lets an event without a points table become not scored', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Eucharistic Celebration']);

    $saved = app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Eucharistic Celebration', $event->id, scored: false),
    );

    expect($saved->isScored)->toBeFalse();
});

it('announces a judged event after commit so Judging can create its setup', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $received = [];
    EventFacade::listen(JudgedEventSaved::class, function (JudgedEventSaved $event) use (&$received): void {
        $received[] = $event;
    });

    $saved = app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Talent Show', format: ScoringFormat::Rubric, judged: true),
    );

    expect($received)->toHaveCount(1)
        ->and($received[0]->eventId)->toBe($saved->id)
        ->and($received[0]->editionId)->toBe($edition->id)
        ->and($received[0]->eventName)->toBe('Talent Show');
});

it('does not announce an event that is not judged', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $received = [];
    EventFacade::listen(JudgedEventSaved::class, function (JudgedEventSaved $event) use (&$received): void {
        $received[] = $event;
    });

    app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id));

    expect($received)->toBe([]);
});

it('does not announce a judged event when nothing changed', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $actor = Support::actor(Role::Organizer);
    $saved = app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id, 'Talent Show', format: ScoringFormat::Rubric, judged: true));
    $received = [];
    EventFacade::listen(JudgedEventSaved::class, function (JudgedEventSaved $event) use (&$received): void {
        $received[] = $event;
    });

    app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $category->id, 'Talent Show', $saved->id, ScoringFormat::Rubric, judged: true));

    expect($received)->toBe([]);
});

it('rolls the event back and announces nothing when the audit row cannot be written', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);
    $received = [];
    EventFacade::listen(JudgedEventSaved::class, function (JudgedEventSaved $event) use (&$received): void {
        $received[] = $event;
    });

    $attempt = fn (): mixed => app(SaveEventAction::class)->execute(
        Support::actor(Role::Organizer),
        EventInputs::event($edition->id, $category->id, 'Talent Show', format: ScoringFormat::Rubric, judged: true),
    );

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('events', 0);
    assertDatabaseCount('event_entries', 0);
    expect($received)->toBe([]);
});

it('refuses a scored event in a category without a weight when the edition uses percentage-based scoring', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $actor = Support::actor(Role::Organizer);
    $weighted = CategoryFactory::new()->createOne();
    $unweighted = CategoryFactory::new()->createOne();
    DB::table('editions')->where('id', $edition->id)->update(['overall_scoring_method' => 'percentage']);
    EditionCategoryWeightFactory::new()->createOne(['edition_id' => $edition->id, 'category_id' => $weighted->id, 'weight' => '100.00']);

    $exception = Thrown::by(
        fn (): mixed => app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $unweighted->id)),
        EventValidationException::class,
    );

    expect($exception->problemExtensions())->toHaveKey('errors.category_id');
    assertDatabaseCount('events', 0);

    $saved = app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $weighted->id));
    $unscored = app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $unweighted->id, 'Opening Ceremony', scored: false));

    expect($saved->categoryId)->toBe($weighted->id)
        ->and($unscored->isScored)->toBeFalse();

    expect(fn (): mixed => app(SaveEventAction::class)->execute($actor, EventInputs::event($edition->id, $unweighted->id, 'Basketball', $saved->id)))
        ->toThrow(EventValidationException::class, 'the category has no weight');
    expect(Event::query()->findOrFail($saved->id)->category_id)->toBe($weighted->id);
});

it('accepts a scored event in any category when the edition uses accumulated points', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();

    $saved = app(SaveEventAction::class)->execute(Support::actor(Role::Organizer), EventInputs::event($edition->id, $category->id));

    expect($saved->isScored)->toBeTrue();
});
