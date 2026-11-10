<?php

declare(strict_types=1);

use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Events\JudgedEventSaved;
use App\Features\Judging\Actions\CreateJudgingSetupAction;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Database\Factories\CategoryFactory;
use Database\Factories\EventFactory;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

function judgingEventSaved(int $editionId, int $eventId): JudgedEventSaved
{
    return new JudgedEventSaved($editionId, $eventId, 'Hiyas ng NDDU');
}

it('creates the judging setup of a judged event without a method', function (): void {
    $editionId = JudgingWorld::activeEdition();
    $eventId = EventFactory::new()->forEdition($editionId)->judged()->createOne()->id;

    event(judgingEventSaved($editionId, $eventId));

    $setup = JudgingSetup::query()->sole();

    expect($setup->event_id)->toBe($eventId);
    expect($setup->method)->toBe(JudgeMethod::Unset);
    expect($setup->scale_min)->toBeNull();
    expect($setup->scale_max)->toBeNull();
    expect($setup->scale_step)->toBeNull();

    $rows = AuditRows::all('judging.setup_updated');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_type'])->toBe('system');
    expect($rows[0]['subject_type'])->toBe('event');
    expect($rows[0]['subject_id'])->toBe($eventId);
    expect($rows[0]['edition_id'])->toBe($editionId);
    expect(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['event_id' => $eventId, 'method' => 'unset', 'created' => true]));
});

it('is idempotent and leaves an existing setup alone', function (): void {
    $scene = JudgingWorld::scene();

    event(judgingEventSaved($scene->editionId, $scene->eventId));
    event(judgingEventSaved($scene->editionId, $scene->eventId));

    expect(resolve(CreateJudgingSetupAction::class)->execute(ActorData::system(), $scene->editionId, $scene->eventId))->toBeFalse();
    expect(JudgingSetup::query()->count())->toBe(1);
    expect(JudgingSetup::query()->sole()->method)->toBe(JudgeMethod::Average);
    expect(AuditRows::count('judging.setup_updated'))->toBe(0);
});

it('creates the setup when SSG saves a judged event through the Events action', function (): void {
    $editionId = JudgingWorld::activeEdition();
    $category = CategoryFactory::new()->createOne();

    $event = resolve(SaveEventAction::class)->execute(JudgingWorld::organizer(), new SaveEventData(
        id: null,
        editionId: $editionId,
        categoryId: $category->id,
        name: 'Hiyas ng NDDU',
        scoringFormat: ScoringFormat::Rubric,
        isScored: true,
        isJudged: true,
        tiePolicy: TiePolicy::Average,
        forfeitPolicy: ForfeitPolicy::CloseGap,
        roundRule: RoundRule::None,
        releaseDelayOverride: null,
    ));

    expect(JudgingSetup::query()->sole()->event_id)->toBe($event->id);
});

it('does not create a setup for an event that is not judged', function (): void {
    $editionId = JudgingWorld::activeEdition();
    $category = CategoryFactory::new()->createOne();

    resolve(SaveEventAction::class)->execute(JudgingWorld::organizer(), new SaveEventData(
        id: null,
        editionId: $editionId,
        categoryId: $category->id,
        name: 'Basketball',
        scoringFormat: ScoringFormat::RankPoints,
        isScored: true,
        isJudged: false,
        tiePolicy: TiePolicy::Average,
        forfeitPolicy: ForfeitPolicy::CloseGap,
        roundRule: RoundRule::None,
        releaseDelayOverride: null,
    ));

    expect(JudgingSetup::query()->count())->toBe(0);
});

it('keeps the creation of a setup out of reach of anyone but the system', function (Role $role): void {
    $editionId = JudgingWorld::activeEdition();
    $eventId = EventFactory::new()->forEdition($editionId)->judged()->createOne()->id;

    $exception = Thrown::by(fn () => resolve(CreateJudgingSetupAction::class)->execute(JudgingWorld::user($role), $editionId, $eventId), ForbiddenException::class);

    expect($exception->getMessage())->toBe('You are not allowed to create a judging setup.');
    expect(JudgingSetup::query()->count())->toBe(0);
    expect(AuditRows::count('auth.denied'))->toBe(1);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('refuses a judge as the author of a setup', function (): void {
    $editionId = JudgingWorld::activeEdition();
    $eventId = EventFactory::new()->forEdition($editionId)->judged()->createOne()->id;
    $judge = new ActorData(ActorKind::Judge, 5, null, 'HYS-J01');

    Thrown::by(fn () => resolve(CreateJudgingSetupAction::class)->execute($judge, $editionId, $eventId), ForbiddenException::class);

    expect(JudgingSetup::query()->count())->toBe(0);
});
