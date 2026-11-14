<?php

declare(strict_types=1);

use App\Features\Editions\Actions\SaveTieBreakRulesAction;
use App\Features\Editions\Contracts\TieBreakParameterOptions;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Exceptions\InvalidTieBreakRulesException;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\FailingAuditRecorder;
use App\Features\Editions\Tests\Support\FakeTieBreakParameterOptions;
use App\Features\Editions\Tests\Support\Inputs;
use App\Features\Editions\Tests\Support\TieBreakScene;
use App\Features\Editions\Tests\Support\Users;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('stores a full ordered list with its event and category parameters and audits before and after', function (): void {
    $scene = TieBreakScene::build();
    $actor = Users::actor(Role::Organizer);

    $saved = app(SaveTieBreakRulesAction::class)->execute($actor, Inputs::tieBreakRules($scene->editionId, [
        Inputs::rule(1, TieRuleType::TotalPoints),
        Inputs::rule(2, TieRuleType::GoldCount),
        Inputs::rule(3, TieRuleType::SilverCount),
        Inputs::rule(4, TieRuleType::BronzeCount),
        Inputs::rule(5, TieRuleType::EventRank, eventId: $scene->eventId),
        Inputs::rule(6, TieRuleType::CategoryPoints, categoryId: $scene->categoryId),
        Inputs::rule(7, TieRuleType::FewerForfeits),
        Inputs::rule(8, TieRuleType::Manual),
    ]));

    expect($saved)->toHaveCount(8)
        ->and($saved[4])->toEqual(new TieBreakRuleData(5, TieRuleType::EventRank, $scene->eventId));

    $stored = TieBreakRule::query()->where('edition_id', $scene->editionId)->orderBy('position')->get();
    $eventRule = TieBreakRule::query()->where('edition_id', $scene->editionId)->where('position', 5)->firstOrFail();
    $categoryRule = TieBreakRule::query()->where('edition_id', $scene->editionId)->where('position', 6)->firstOrFail();

    expect($stored->map(fn (TieBreakRule $rule): string => $rule->rule_type->value)->all())->toBe([
        'total_points', 'gold_count', 'silver_count', 'bronze_count', 'event_rank', 'category_points', 'fewer_forfeits', 'manual',
    ])
        ->and($eventRule->param_event_id)->toBe($scene->eventId)
        ->and($eventRule->param_category_id)->toBeNull()
        ->and($categoryRule->param_category_id)->toBe($scene->categoryId)
        ->and($categoryRule->param_event_id)->toBeNull();

    $audit = AuditLogReader::all('edition.updated');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('edition.updated')
        ->and($audit[0]['actor_id'])->toBe($actor->id)
        ->and($audit[0]['subject_type'])->toBe('edition')
        ->and($audit[0]['subject_id'])->toBe($scene->editionId)
        ->and($audit[0]['edition_id'])->toBe($scene->editionId)
        ->and($audit[0]['reason'])->toBe('tie-break rules replaced')
        ->and(CanonicalJson::of($audit[0]['before']))->toBe(CanonicalJson::of(['tie_break_rules' => []]))
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['tie_break_rules' => [
            ['position' => 1, 'type' => 'total_points', 'event_id' => null, 'category_id' => null],
            ['position' => 2, 'type' => 'gold_count', 'event_id' => null, 'category_id' => null],
            ['position' => 3, 'type' => 'silver_count', 'event_id' => null, 'category_id' => null],
            ['position' => 4, 'type' => 'bronze_count', 'event_id' => null, 'category_id' => null],
            ['position' => 5, 'type' => 'event_rank', 'event_id' => $scene->eventId, 'category_id' => null],
            ['position' => 6, 'type' => 'category_points', 'event_id' => null, 'category_id' => $scene->categoryId],
            ['position' => 7, 'type' => 'fewer_forfeits', 'event_id' => null, 'category_id' => null],
            ['position' => 8, 'type' => 'manual', 'event_id' => null, 'category_id' => null],
        ]]));
});

it('accepts a list that holds only total points', function (): void {
    $scene = TieBreakScene::build();

    $saved = app(SaveTieBreakRulesAction::class)->execute(
        Users::actor(Role::Organizer),
        Inputs::tieBreakRules($scene->editionId, [Inputs::rule(1, TieRuleType::TotalPoints)]),
    );

    expect($saved)->toHaveCount(1);
    assertDatabaseCount('tie_break_rules', 1);
});

it('accepts several event ranks and category points rules with different parameters', function (): void {
    $scene = TieBreakScene::build();

    app(SaveTieBreakRulesAction::class)->execute(Users::actor(Role::Organizer), Inputs::tieBreakRules($scene->editionId, [
        Inputs::rule(1, TieRuleType::TotalPoints),
        Inputs::rule(2, TieRuleType::EventRank, eventId: $scene->eventId),
        Inputs::rule(3, TieRuleType::EventRank, eventId: $scene->secondEventId),
        Inputs::rule(4, TieRuleType::CategoryPoints, categoryId: $scene->categoryId),
        Inputs::rule(5, TieRuleType::CategoryPoints, categoryId: $scene->secondCategoryId),
    ]));

    assertDatabaseCount('tie_break_rules', 5);
});

it('replaces the whole stored list and keeps the rules of other editions', function (): void {
    $scene = TieBreakScene::build();
    TieBreakRule::factory()->create(['edition_id' => $scene->editionId, 'position' => 1]);
    TieBreakRule::factory()->ofType(TieRuleType::GoldCount)->create(['edition_id' => $scene->editionId, 'position' => 2]);
    TieBreakRule::factory()->forEvent($scene->eventId)->create(['edition_id' => $scene->editionId, 'position' => 3]);
    TieBreakRule::factory()->create(['edition_id' => $scene->otherEditionId, 'position' => 1]);

    app(SaveTieBreakRulesAction::class)->execute(Users::actor(Role::Organizer), Inputs::tieBreakRules($scene->editionId, [
        Inputs::rule(1, TieRuleType::TotalPoints),
        Inputs::rule(2, TieRuleType::BronzeCount),
    ]));

    $stored = TieBreakRule::query()->where('edition_id', $scene->editionId)->orderBy('position')->get();

    expect($stored->map(fn (TieBreakRule $rule): string => $rule->rule_type->value)->all())
        ->toBe(['total_points', 'bronze_count']);
    expect(TieBreakRule::query()->where('edition_id', $scene->otherEditionId)->count())->toBe(1);

    $audit = AuditLogReader::all('edition.updated');

    expect($audit)->toHaveCount(1)
        ->and(CanonicalJson::of($audit[0]['before']))->toBe(CanonicalJson::of(['tie_break_rules' => [
            ['position' => 1, 'type' => 'total_points', 'event_id' => null, 'category_id' => null],
            ['position' => 2, 'type' => 'gold_count', 'event_id' => null, 'category_id' => null],
            ['position' => 3, 'type' => 'event_rank', 'event_id' => $scene->eventId, 'category_id' => null],
        ]]))
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['tie_break_rules' => [
            ['position' => 1, 'type' => 'total_points', 'event_id' => null, 'category_id' => null],
            ['position' => 2, 'type' => 'bronze_count', 'event_id' => null, 'category_id' => null],
        ]]));
});

it('writes and audits nothing when the list equals the stored one', function (): void {
    $scene = TieBreakScene::build();
    TieBreakRule::factory()->create(['edition_id' => $scene->editionId, 'position' => 1]);
    TieBreakRule::factory()->forCategory($scene->categoryId)->create(['edition_id' => $scene->editionId, 'position' => 2]);
    $firstId = TieBreakRule::query()->where('edition_id', $scene->editionId)->orderBy('position')->value('id');

    $saved = app(SaveTieBreakRulesAction::class)->execute(Users::actor(Role::Organizer), Inputs::tieBreakRules($scene->editionId, [
        Inputs::rule(1, TieRuleType::TotalPoints),
        Inputs::rule(2, TieRuleType::CategoryPoints, categoryId: $scene->categoryId),
    ]));

    expect($saved)->toHaveCount(2)
        ->and(AuditLogReader::all())->toBe([])
        ->and(TieBreakRule::query()->where('edition_id', $scene->editionId)->orderBy('position')->value('id'))->toBe($firstId);
});

it('rejects a list that breaks a rule, names the problem and leaves the stored list and audit log untouched', function (Closure $rules, string $detail): void {
    $scene = TieBreakScene::build();
    TieBreakRule::factory()->create(['edition_id' => $scene->editionId, 'position' => 1]);

    /** @var array<int, TieBreakRuleData> $list */
    $list = $rules($scene);

    $attempt = fn (): mixed => app(SaveTieBreakRulesAction::class)->execute(
        Users::actor(Role::Organizer),
        Inputs::tieBreakRules($scene->editionId, $list),
    );

    $exception = Thrown::by($attempt, InvalidTieBreakRulesException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe($detail);
    assertDatabaseCount('tie_break_rules', 1);
    expect(AuditLogReader::all())->toBe([]);
})->with([
    'a gap in the positions' => [
        fn (): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(3, TieRuleType::GoldCount)],
        'Tie-break rule positions must run 1, 2, 3 and so on with no gap and no repeat.',
    ],
    'a first rule that is not total points' => [
        fn (): array => [Inputs::rule(1, TieRuleType::GoldCount), Inputs::rule(2, TieRuleType::TotalPoints)],
        'The first tie-break rule must be total points.',
    ],
    'an event of another edition' => [
        fn (TieBreakScene $scene): array => [Inputs::rule(1, TieRuleType::TotalPoints), Inputs::rule(2, TieRuleType::EventRank, eventId: $scene->otherEventId)],
        'Rule 2 names an event that is not part of this edition.',
    ],
]);

it('turns an event removed during the save into a validation problem and rolls the list back', function (): void {
    $scene = TieBreakScene::build();
    TieBreakRule::factory()->create(['edition_id' => $scene->editionId, 'position' => 1]);
    app()->instance(TieBreakParameterOptions::class, new FakeTieBreakParameterOptions([$scene->editionId => [999_999 => 'Gone']]));

    $attempt = fn (): mixed => app(SaveTieBreakRulesAction::class)->execute(
        Users::actor(Role::Organizer),
        Inputs::tieBreakRules($scene->editionId, [
            Inputs::rule(1, TieRuleType::TotalPoints),
            Inputs::rule(2, TieRuleType::EventRank, eventId: 999_999),
        ]),
    );

    $exception = Thrown::by($attempt, InvalidTieBreakRulesException::class);

    expect($exception->problemDetail())->toBe('An event or category in the list was removed while saving. Reload the page and try again.');
    assertDatabaseCount('tie_break_rules', 1);
    assertDatabaseHas('tie_break_rules', ['edition_id' => $scene->editionId, 'position' => 1, 'rule_type' => 'total_points']);
    expect(AuditLogReader::all())->toBe([]);
});

it('reports an unknown edition as not found without auditing', function (): void {
    $scene = TieBreakScene::build();

    $attempt = fn (): mixed => app(SaveTieBreakRulesAction::class)->execute(
        Users::actor(Role::Organizer),
        Inputs::tieBreakRules($scene->otherEditionId + 1, [Inputs::rule(1, TieRuleType::TotalPoints)]),
    );

    $exception = Thrown::by($attempt, EditionNotFoundException::class);

    expect($exception->problemType())->toBe(ProblemType::NotFound);
    assertDatabaseCount('tie_break_rules', 0);
    expect(AuditLogReader::all())->toBe([]);
});

it('refuses every role outside the tie-break policy, including the JPG admin, and audits the denial', function (ActorData $actor): void {
    $scene = TieBreakScene::build();
    TieBreakRule::factory()->create(['edition_id' => $scene->editionId, 'position' => 1]);

    $attempt = fn (): mixed => app(SaveTieBreakRulesAction::class)->execute($actor, Inputs::tieBreakRules($scene->editionId, [
        Inputs::rule(1, TieRuleType::TotalPoints),
        Inputs::rule(2, TieRuleType::GoldCount),
    ]));

    $exception = Thrown::by($attempt, ForbiddenException::class);

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    assertDatabaseCount('tie_break_rules', 1);
    expect(CanonicalJson::of(AuditLogReader::all()))->toBe(CanonicalJson::of([[
        'action' => 'auth.denied',
        'actor_type' => $actor->kind->value,
        'actor_id' => $actor->id,
        'subject_type' => 'edition',
        'subject_id' => $scene->editionId,
        'edition_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'editions.tie_break.manage',
    ]]));
})->with([
    'admin' => fn (): ActorData => Users::actor(Role::Admin),
    'tabulator' => fn (): ActorData => Users::actor(Role::Tabulator),
    'publication' => fn (): ActorData => Users::actor(Role::Publication),
    'volunteer' => fn (): ActorData => Users::actor(Role::Volunteer),
    'judge' => fn (): ActorData => Users::judge(),
    'system' => ActorData::system(),
]);

it('rolls the replacement back when the audit row cannot be written', function (): void {
    $scene = TieBreakScene::build();
    TieBreakRule::factory()->create(['edition_id' => $scene->editionId, 'position' => 1]);
    $actor = Users::actor(Role::Organizer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveTieBreakRulesAction::class)->execute($actor, Inputs::tieBreakRules($scene->editionId, [
        Inputs::rule(1, TieRuleType::TotalPoints),
        Inputs::rule(2, TieRuleType::GoldCount),
    ]));

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('tie_break_rules', 1);
});

it('recomputes the official and projected standings when the list changes', function (): void {
    $scene = TieBreakScene::build();

    app(SaveTieBreakRulesAction::class)->execute(Users::actor(Role::Organizer), Inputs::tieBreakRules($scene->editionId, [
        Inputs::rule(1, TieRuleType::TotalPoints),
        Inputs::rule(2, TieRuleType::GoldCount),
    ]));

    expect(StandingSnapshot::latestFor($scene->editionId, StandingView::Official))->not->toBeNull()
        ->and(StandingSnapshot::latestFor($scene->editionId, StandingView::Projected))->not->toBeNull();
});
