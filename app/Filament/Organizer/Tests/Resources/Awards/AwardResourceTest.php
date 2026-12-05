<?php

declare(strict_types=1);

use App\Features\Events\Models\Event;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Standings\Models\Award;
use App\Filament\Organizer\Resources\Awards\AwardResource;
use App\Filament\Organizer\Resources\Awards\Pages\CreateAward;
use App\Filament\Organizer\Resources\Awards\Pages\EditAward;
use App\Filament\Organizer\Resources\Awards\Pages\ListAwards;
use App\Shared\Authorization\Role;
use Database\Factories\AwardFactory;
use Database\Factories\AwardWinnerFactory;
use Database\Factories\DeliberationFactory;
use Database\Factories\TeamFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
});

/**
 * @return array{int, Event}
 */
function awardsPanelEdition(): array
{
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));

    return [$edition->id, Event::factory()->forEdition($edition->id)->createOne(['name' => 'Debate'])];
}

it('opens for the organizer only', function (Role $role, int $status): void {
    awardsPanelEdition();
    actingAs(Support::user($role));

    get(AwardResource::getUrl('index', panel: 'organizer'))->assertStatus($status);
})->with([
    'organizer' => [Role::Organizer, 200],
    'tabulator' => [Role::Tabulator, 403],
    'publication' => [Role::Publication, 403],
    'admin' => [Role::Admin, 403],
]);

it('lists the awards of the current edition with event, points and winner status', function (): void {
    [$editionId, $debate] = awardsPanelEdition();
    $other = Support::edition(name: 'Other');
    $won = AwardFactory::new()->forEvent($debate)->titled('Best Debater')->tenths(750)->createOne();
    $open = AwardFactory::new()->forEvent($debate)->titled('Best Speaker')->tenths(0)->createOne();
    $elsewhere = AwardFactory::new()->forEvent(Event::factory()->forEdition($other->id)->createOne())->createOne();
    AwardWinnerFactory::new()->forAward($won, DeliberationFactory::new()->createOne(['edition_id' => $editionId]), TeamFactory::new()->createOne()->id)->createOne(['winner_names' => ['Juan Dela Cruz']]);

    Livewire::test(ListAwards::class)
        ->assertCanSeeTableRecords([$won, $open], inOrder: true)
        ->assertCanNotSeeTableRecords([$elsewhere])
        ->assertSeeText('Debate')
        ->assertSeeText('75.0')
        ->assertSeeText('Assigned')
        ->assertSeeText('Juan Dela Cruz')
        ->assertSeeText('No winner yet')
        ->assertTableActionHidden('edit', $won)
        ->assertTableActionHidden('delete', $won)
        ->assertTableActionVisible('edit', $open);
});

it('creates an award through the save action', function (): void {
    [, $debate] = awardsPanelEdition();

    Livewire::test(CreateAward::class)
        ->fillForm(['event_id' => $debate->id, 'title' => 'Best Debater', 'points' => '75'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Award::query()->sole()->points_tenths)->toBe(750)
        ->and(DB::table('audit_log')->where('action', 'award.created')->count())->toBe(1);
});

it('validates the title and points and shows a duplicate as a problem', function (): void {
    [, $debate] = awardsPanelEdition();
    AwardFactory::new()->forEvent($debate)->titled('Best Debater')->createOne();

    Livewire::test(CreateAward::class)
        ->fillForm(['event_id' => $debate->id, 'title' => 'Ab', 'points' => '7.55'])
        ->call('create')
        ->assertHasFormErrors(['title' => 'min', 'points' => 'regex']);

    Livewire::test(CreateAward::class)
        ->fillForm(['event_id' => $debate->id, 'title' => 'best debater', 'points' => '75'])
        ->call('create')
        ->assertNotified();

    expect(Award::query()->count())->toBe(1);
});

it('edits the points of an award without a winner', function (): void {
    [, $debate] = awardsPanelEdition();
    $award = AwardFactory::new()->forEvent($debate)->tenths(750)->createOne();

    Livewire::test(EditAward::class, ['record' => $award->getRouteKey()])
        ->assertFormSet(['points' => '75.0'])
        ->fillForm(['points' => '100'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($award->fresh()?->points_tenths)->toBe(1000);
});

it('deletes an award without a winner from the list', function (): void {
    [, $debate] = awardsPanelEdition();
    $award = AwardFactory::new()->forEvent($debate)->createOne();

    Livewire::test(ListAwards::class)
        ->callAction(TestAction::make('delete')->table($award))
        ->assertNotified('Award deleted');

    expect(Award::query()->count())->toBe(0);
});

it('cannot open an award of another edition', function (): void {
    awardsPanelEdition();
    $other = Support::edition(name: 'Other');
    $award = AwardFactory::new()->forEvent(Event::factory()->forEdition($other->id)->createOne())->createOne();

    Livewire::test(EditAward::class, ['record' => $award->getRouteKey()])->assertNotFound();
});

it('encodes an award title that contains markup', function (): void {
    [, $debate] = awardsPanelEdition();
    AwardFactory::new()->forEvent($debate)->titled('<script>alert(1)</script>')->createOne();

    Livewire::test(ListAwards::class)
        ->assertSeeText('<script>alert(1)</script>')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('lists the awards with a constant number of queries', function (): void {
    [$editionId, $debate] = awardsPanelEdition();
    $deliberation = DeliberationFactory::new()->createOne(['edition_id' => $editionId]);
    $team = TeamFactory::new()->createOne()->id;
    $award = AwardFactory::new()->forEvent($debate)->titled('Award 0')->createOne();
    AwardWinnerFactory::new()->forAward($award, $deliberation, $team)->createOne();
    DB::enableQueryLog();
    Livewire::test(ListAwards::class);
    $few = count(DB::getQueryLog());

    foreach (range(1, 20) as $index) {
        $more = AwardFactory::new()->forEvent($debate)->titled('Award '.$index)->createOne();
        AwardWinnerFactory::new()->forAward($more, $deliberation, $team)->createOne();
    }

    DB::flushQueryLog();
    Livewire::test(ListAwards::class);

    expect(count(DB::getQueryLog()))->toBe($few);
});

it('creates an award of the whole edition with more places', function (): void {
    awardsPanelEdition();

    Livewire::test(CreateAward::class)
        ->fillForm(['event_id' => null, 'title' => 'Best Float', 'points' => '250', 'places' => [['points' => '225'], ['points' => '200'], ['points' => '175']]])
        ->call('create')
        ->assertHasNoFormErrors();

    $award = Award::query()->sole();

    expect($award->event_id)->toBeNull()
        ->and($award->places->pluck('points_tenths', 'place')->all())->toBe([2 => 2250, 3 => 2000, 4 => 1750]);
});

it('creates a Best in award from weighted segments of a pageant and refuses weights that miss 100', function (): void {
    [$editionId] = awardsPanelEdition();
    $pageant = Event::factory()->forEdition($editionId)->pageant()->createOne(['name' => 'Hiyas: Binibini']);
    $video = Event::factory()->segmentOf($pageant, '20.00')->createOne(['name' => 'Hiyas: Binibini, Advocacy Video']);
    $speech = Event::factory()->segmentOf($pageant, '80.00')->createOne(['name' => 'Hiyas: Binibini, Advocacy Speech']);
    $form = [
        'event_id' => $pageant->id,
        'title' => 'Best Advocacy (Binibini)',
        'points' => '250',
        'segments' => [['event_id' => $video->id, 'weight' => '40'], ['event_id' => $speech->id, 'weight' => '60']],
    ];

    Livewire::test(CreateAward::class)
        ->fillForm([...$form, 'segments' => [['event_id' => $video->id, 'weight' => '40'], ['event_id' => $speech->id, 'weight' => '50']]])
        ->call('create')
        ->assertNotified();

    expect(Award::query()->count())->toBe(0);

    Livewire::test(CreateAward::class)->fillForm($form)->call('create')->assertHasNoFormErrors();

    expect(Award::query()->sole()->segments->pluck('weight_hundredths', 'event_id')->all())->toBe([$video->id => 4000, $speech->id => 6000]);
});

it('refuses Best in segment weights that do not total exactly 100', function (string $speechWeight): void {
    [$editionId] = awardsPanelEdition();
    $pageant = Event::factory()->forEdition($editionId)->pageant()->createOne(['name' => 'Hiyas: Binibini']);
    $video = Event::factory()->segmentOf($pageant, '20.00')->createOne(['name' => 'Hiyas: Binibini, Advocacy Video']);
    $speech = Event::factory()->segmentOf($pageant, '80.00')->createOne(['name' => 'Hiyas: Binibini, Advocacy Speech']);

    Livewire::test(CreateAward::class)
        ->fillForm([
            'event_id' => $pageant->id,
            'title' => 'Best Advocacy (Binibini)',
            'points' => '250',
            'segments' => [['event_id' => $video->id, 'weight' => '40'], ['event_id' => $speech->id, 'weight' => $speechWeight]],
        ])
        ->call('create')
        ->assertNotified();

    expect(Award::query()->count())->toBe(0);
})->with([
    'total 99' => ['59'],
    'total 99.99' => ['59.99'],
    'total 101' => ['61'],
]);
