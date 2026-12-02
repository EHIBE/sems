<?php

declare(strict_types=1);

use App\Features\Standings\Actions\AssignAwardWinnerAction;
use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\DTOs\AwardWinnerData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Components\Queries\DeliberationPanel;
use App\Filament\Tabulator\Pages\ConsolidationPage;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\AwardFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
    FrozenClock::at('2026-12-14 04:00:00');
});

/**
 * @return array{StandingsWorld, Award, Award}
 */
function boardWithAwards(bool $start = true): array
{
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::with(Role::Tabulator);
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);

    if ($start) {
        resolve(StartDeliberationAction::class)->execute($tabulator->toActorData(), $world->editionId);
    }

    actingAs($tabulator);

    return [
        $world,
        AwardFactory::new()->titled('Best Debater')->tenths(750)->createOne(['edition_id' => $world->editionId, 'event_id' => StandingsWorld::CHESS]),
        AwardFactory::new()->titled('<b>Best Speaker</b>')->tenths(0)->createOne(['edition_id' => $world->editionId, 'event_id' => StandingsWorld::CHESS]),
    ];
}

it('assigns an award winner from the board and offers only the teams placed in the award event', function (): void {
    [$world, $debater] = boardWithAwards();

    expect(resolve(DeliberationPanel::class)->eligibleTeams($world->editionId, $debater->id))->toBe([Scene::BC => 'BC', Scene::CEAS => 'CEAS', Scene::CEAT => 'CEAT', Scene::SHS => 'SHS'])
        ->and(resolve(DeliberationPanel::class)->eligibleTeams($world->editionId, 999))->toBe([]);

    Livewire::test(ConsolidationPage::class)
        ->callAction('assignAwardWinner', ['award_id' => $debater->id, 'team_id' => Scene::SHS, 'winner_name' => 'Juan Dela Cruz'])
        ->assertHasNoActionErrors()
        ->assertNotified('Award winner assigned');

    expect(AwardWinner::query()->sole()->winner_names)->toBe(['Juan Dela Cruz'])
        ->and(AwardWinner::query()->sole()->addition_id)->toBeInt();
});

it('assigns the team itself or several people as the winner from the board', function (): void {
    [, $debater, $speaker] = boardWithAwards();

    Livewire::test(ConsolidationPage::class)
        ->callAction('assignAwardWinner', ['award_id' => $debater->id, 'team_id' => Scene::SHS, 'winner_kind' => 'team'])
        ->assertHasNoActionErrors();

    Livewire::test(ConsolidationPage::class)
        ->callAction('assignAwardWinner', ['award_id' => $speaker->id, 'team_id' => Scene::BC, 'winner_kind' => 'individuals', 'winner_names' => ['Juan Dela Cruz']])
        ->assertHasActionErrors(['winner_names']);

    Livewire::test(ConsolidationPage::class)
        ->callAction('assignAwardWinner', ['award_id' => $speaker->id, 'team_id' => Scene::BC, 'winner_kind' => 'individuals', 'winner_names' => ['Juan Dela Cruz', 'Maria Santos']])
        ->assertHasNoActionErrors();

    expect(AwardWinner::query()->orderBy('id')->pluck('winner_names')->all())->toBe([[], ['Juan Dela Cruz', 'Maria Santos']]);
});

it('refuses a team without a place in the award event on submit', function (): void {
    [, $debater] = boardWithAwards();

    Livewire::test(ConsolidationPage::class)
        ->callAction('assignAwardWinner', ['award_id' => $debater->id, 'team_id' => Scene::CHS, 'winner_name' => 'Juan Dela Cruz'])
        ->assertHasActionErrors(['team_id']);

    expect(AwardWinner::query()->count())->toBe(0);
});

it('removes an award winner with a reason and lists the awards escaped', function (): void {
    [$world, , $speaker] = boardWithAwards();
    $winner = resolve(AssignAwardWinnerAction::class)->execute(Users::actor(Role::Tabulator), new AwardWinnerData($world->editionId, $speaker->id, Scene::BC, ['<script>x</script> Maria']));

    $list = Livewire::test(ConsolidationPage::class)->mountAction('viewAwards');
    $list->assertMountedActionModalSee('Chess: <b>Best Speaker</b>, BC, <script>x</script> Maria');
    $list->assertMountedActionModalSee('Chess: Best Debater (+75.0), no winner yet');
    $list->assertMountedActionModalDontSee('<script>x', false);

    Livewire::test(ConsolidationPage::class)
        ->callAction('removeAwardWinner', ['winner_id' => $winner->id, 'reason' => 'Assigned to the wrong debater.'])
        ->assertNotified('Award winner removed')
        ->assertActionHidden('removeAwardWinner');

    expect($winner->fresh()?->isActive())->toBeFalse();
});

it('hides the award winner controls before the deliberation starts, lists the awards on finalize and freezes them after', function (): void {
    [$world, $debater] = boardWithAwards(start: false);

    Livewire::test(ConsolidationPage::class)
        ->assertActionHidden('assignAwardWinner')
        ->assertActionHidden('viewAwards');

    $tabulator = Users::actor(Role::Tabulator);
    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    resolve(AssignAwardWinnerAction::class)->execute($tabulator, new AwardWinnerData($world->editionId, $debater->id, Scene::SHS, ['Juan Dela Cruz']));

    $finalize = Livewire::test(ConsolidationPage::class)->mountAction('finalizeDeliberation');
    $finalize->assertMountedActionModalSee('Chess: Best Debater (+75.0), SHS, Juan Dela Cruz');
    $finalize->assertMountedActionModalSee('no winner yet');

    resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'COA read every award winner aloud and agreed.');

    Livewire::test(ConsolidationPage::class)
        ->assertActionHidden('assignAwardWinner')
        ->assertActionHidden('removeAwardWinner')
        ->assertActionVisible('viewAwards');
});

it('ignores a forged assign call from a staff role that can only view the board', function (Role $role): void {
    [, $debater] = boardWithAwards();
    actingAs(Users::with($role));

    $page = Livewire::test(ConsolidationPage::class)->assertActionHidden('assignAwardWinner');
    $page->call('mountAction', 'assignAwardWinner');
    $page->set('mountedActions.0.data', ['award_id' => $debater->id, 'team_id' => Scene::SHS, 'winner_name' => 'Juan Dela Cruz']);
    $page->call('callMountedAction');

    expect(AwardWinner::query()->count())->toBe(0);
})->with([Role::Admin, Role::Organizer, Role::Publication]);

it('confirms the places of a ranked award one at a time and offers only the open places', function (): void {
    [$world, $debater] = boardWithAwards();
    $debater->places()->create(['place' => 2, 'points_tenths' => 500]);
    $panel = resolve(DeliberationPanel::class);

    expect($panel->placeChoices($world->editionId, $debater->id))->toBe([1 => '1st place, 75.0 points', 2 => '2nd place, 50.0 points']);

    Livewire::test(ConsolidationPage::class)
        ->callAction('assignAwardWinner', ['award_id' => $debater->id, 'place' => 2, 'team_id' => Scene::SHS, 'winner_kind' => 'team'])
        ->assertHasNoActionErrors();

    expect(AwardWinner::query()->sole()->place)->toBe(2)
        ->and($panel->placeChoices($world->editionId, $debater->id))->toBe([1 => '1st place, 75.0 points'])
        ->and($panel->awardChoices($world->editionId, withoutWinnerOnly: true))->toHaveKey($debater->id);
});

it('offers every team of the edition for an award of the whole edition', function (): void {
    [$world] = boardWithAwards();
    $float = AwardFactory::new()->titled('Best Float')->tenths(1500)->createOne(['edition_id' => $world->editionId, 'event_id' => null]);

    expect(array_keys(resolve(DeliberationPanel::class)->eligibleTeams($world->editionId, $float->id)))->toEqualCanonicalizing(array_keys(Scene::teams()))
        ->and(resolve(DeliberationPanel::class)->awardChoices($world->editionId)[$float->id])->toStartWith('Whole edition: Best Float');
});
