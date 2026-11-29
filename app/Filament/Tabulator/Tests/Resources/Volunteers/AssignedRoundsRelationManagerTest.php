<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Filament\Tabulator\Resources\Volunteers\Pages\ViewVolunteer;
use App\Filament\Tabulator\Resources\Volunteers\RelationManagers\AssignedRoundsRelationManager;
use App\Filament\Tabulator\Resources\Volunteers\VolunteerResource;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Database\Factories\TeamFactory;
use Database\Factories\UserFactory;
use Database\Factories\VenueFactory;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
    Support::useEdition(Support::edition());
});

/**
 * @return array{volunteer: User, other: User}
 */
function assignedRoundsWorld(): array
{
    $volunteer = UserFactory::new()->volunteer()->createOne(['name' => 'Ana Lim']);
    $other = UserFactory::new()->volunteer()->createOne();
    $event = Event::factory()->createOne(['name' => 'Basketball (Men)']);
    $ceat = EventEntry::factory()->forEvent($event->id)->forTeam(TeamFactory::new()->createOne(['code' => 'CEAT'])->id)->createOne();
    $shs = EventEntry::factory()->forEvent($event->id)->forTeam(TeamFactory::new()->createOne(['code' => 'SHS'])->id)->createOne();
    $venue = VenueFactory::new()->createOne(['name' => 'Vivomarista Court']);

    $round1 = RoundFactory::new()->forEvent($event->id)->inSequence(1)->match()
        ->scheduled(new CarbonImmutable('2027-03-23 00:00:00'), new CarbonImmutable('2027-03-23 01:00:00'), '1', $venue->id)->createOne(['name' => 'Round 1']);
    RoundSideFactory::new()->forRound($round1->id, 1)->entry($ceat->id)->create();
    RoundSideFactory::new()->forRound($round1->id, 2)->entry($shs->id)->create();
    $round3 = RoundFactory::new()->forEvent($event->id)->inSequence(3)->match()
        ->scheduled(new CarbonImmutable('2027-03-27 08:00:00'), null, '5')->createOne(['name' => 'Round 3']);
    RoundSideFactory::new()->forRound($round3->id, 1)->create(['source_round_id' => $round1->id, 'source_outcome' => 'winner']);
    RoundSideFactory::new()->forRound($round3->id, 2)->create(['source_round_id' => $round1->id, 'source_outcome' => 'loser']);
    $notMine = RoundFactory::new()->forEvent($event->id)->inSequence(2)->createOne(['name' => 'Round 2']);

    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->forRound($round1->id)->primary()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->forRound($round3->id)->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($other->id)->forRound($notMine->id)->createOne();

    return ['volunteer' => $volunteer, 'other' => $other];
}

it('lists every round assigned to the volunteer with day, date, time, venue, event and matchup, by start time', function (): void {
    actingAs(Support::user(Role::Tabulator));
    ['volunteer' => $volunteer] = assignedRoundsWorld();

    Livewire::test(AssignedRoundsRelationManager::class, ['ownerRecord' => $volunteer, 'pageClass' => ViewVolunteer::class])
        ->assertOk()
        ->assertSeeInOrder(['Day 1', 'Tue, Mar 23, 2027', '8:00 AM to 9:00 AM', 'Vivomarista Court', 'Basketball (Men)', 'Round 1', 'CEAT vs SHS', 'Not entered'])
        ->assertSeeInOrder(['Day 5', 'Round 3', 'Winner of Round 1 vs Loser of Round 1'])
        ->assertDontSee('Round 2');
});

it('filters the assigned rounds by day', function (): void {
    actingAs(Support::user(Role::Tabulator));
    ['volunteer' => $volunteer] = assignedRoundsWorld();

    Livewire::test(AssignedRoundsRelationManager::class, ['ownerRecord' => $volunteer, 'pageClass' => ViewVolunteer::class])
        ->filterTable('day', '5.0')
        ->assertSee('Round 3')
        ->assertDontSee('CEAT vs SHS');
});

it('shows an empty state for a volunteer without rounds', function (): void {
    actingAs(Support::user(Role::Tabulator));
    $volunteer = UserFactory::new()->volunteer()->createOne();

    Livewire::test(AssignedRoundsRelationManager::class, ['ownerRecord' => $volunteer, 'pageClass' => ViewVolunteer::class])
        ->assertSee('No rounds assigned');
});

it('reads the rounds in a constant number of queries however many are assigned', function (): void {
    actingAs(Support::user(Role::Tabulator));
    ['volunteer' => $volunteer] = assignedRoundsWorld();

    DB::enableQueryLog();
    Livewire::test(AssignedRoundsRelationManager::class, ['ownerRecord' => $volunteer, 'pageClass' => ViewVolunteer::class]);
    $few = count(DB::getQueryLog());

    $event = Event::factory()->createOne();

    foreach (range(1, 5) as $sequence) {
        $round = RoundFactory::new()->forEvent($event->id)->inSequence($sequence)->scheduled(new CarbonImmutable('2027-03-24 0'.$sequence.':00:00'))->createOne();
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->forRound($round->id)->createOne();
    }

    DB::flushQueryLog();
    Livewire::test(AssignedRoundsRelationManager::class, ['ownerRecord' => $volunteer, 'pageClass' => ViewVolunteer::class]);

    expect(count(DB::getQueryLog()))->toBe($few);
});

it('opens the volunteer view page with the assigned rounds for the tabulator only', function (): void {
    ['volunteer' => $volunteer] = assignedRoundsWorld();

    actingAs(Support::user(Role::Tabulator));
    get(VolunteerResource::getUrl('view', ['record' => $volunteer->id]))->assertOk()->assertSee('View Ana Lim');

    actingAs(Support::user(Role::Organizer));
    get(VolunteerResource::getUrl('view', ['record' => $volunteer->id]))->assertForbidden();
});
