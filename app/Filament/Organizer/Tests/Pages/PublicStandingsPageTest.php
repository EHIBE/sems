<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Models\CurtainSchedule;
use App\Features\PublicRanking\Models\StandingsCurtain;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Organizer\Pages\PublicStandingsPage;
use App\Filament\Tabulator\Pages\AdditionsPage;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Filament::setCurrentPanel('organizer');
});

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function signInAsOrganizer(): void
{
    actingAs(UserFactory::new()->organizer()->createOne());
}

function hideFromThePage(CurtainMode $mode, string $headline, ?string $message = null): void
{
    resolve(HideStandingsAction::class)->execute(Releases::staff('organizer'), new CurtainData($mode, $headline, $message));
}

it('hides the public standings from the page with the default headline', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    signInAsOrganizer();

    Livewire::test(PublicStandingsPage::class)
        ->assertSee('are shown')
        ->assertActionVisible('hide')
        ->assertActionHidden('reveal')
        ->mountAction('hide')
        ->assertActionDataSet(['mode' => CurtainMode::Curtain, 'headline' => CurtainData::DEFAULT_HEADLINE])
        ->setActionData(['mode' => 'anonymous', 'headline' => '  Who leads?  ', 'message' => "Covered Court 1\r\nat 16:00", 'reveal_at' => '2026-12-14 17:30:00'])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertNotified('Public standings hidden')
        ->assertSee('Hidden: Anonymous')
        ->assertDontSee('are shown');

    $curtain = StandingsCurtain::query()->sole();

    expect($curtain->mode)->toBe(CurtainMode::Anonymous)
        ->and($curtain->headline)->toBe('Who leads?')
        ->and($curtain->message)->toBe("Covered Court 1\nat 16:00")
        ->and($curtain->reveal_at?->toIso8601String())->toBe('2026-12-14T09:30:00+00:00')
        ->and(data_get(Releases::latestPayload(), 'curtain.mode'))->toBe('anonymous');
});

it('shows the hidden state and reveals the standings after a confirmation', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    hideFromThePage(CurtainMode::Curtain, 'Results at the closing programme');
    signInAsOrganizer();

    Livewire::test(PublicStandingsPage::class)
        ->assertSee('Hidden: Curtain')
        ->assertSee('Reveals when you press Reveal now.')
        ->assertActionVisible('reveal')
        ->assertActionExists('reveal', fn (Action $action): bool => $action->getModalDescription() === 'Now hidden in Curtain mode. Everyone sees the full current standings within a minute.')
        ->callAction('reveal')
        ->assertNotified('Public standings revealed');

    expect(StandingsCurtain::query()->count())->toBe(0)
        ->and(Releases::latestPayload())->not->toHaveKey('curtain');
});

it('shows a refused curtain as a notification and stores nothing', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    signInAsOrganizer();

    Livewire::test(PublicStandingsPage::class)
        ->callAction('hide', ['mode' => 'curtain', 'headline' => 'Results soon', 'reveal_at' => '2026-12-14 15:00:00'])
        ->assertNotified('Validation failed');

    expect(StandingsCurtain::query()->count())->toBe(0);
});

it('escapes a headline and message that look like HTML', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    hideFromThePage(CurtainMode::Curtain, '<b>Results</b> soon', '<script>alert(1)</script>');
    signInAsOrganizer();

    Livewire::test(PublicStandingsPage::class)
        ->assertSeeHtml('&lt;b&gt;Results&lt;/b&gt; soon')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('says so and offers no action when there is no public edition', function (): void {
    PublicRankingWorld::activeRehearsal();
    signInAsOrganizer();

    Livewire::test(PublicStandingsPage::class)
        ->assertSee('There is no public edition')
        ->assertActionHidden('hide')
        ->assertActionHidden('reveal')
        ->assertActionHidden('categoryFilter');
});

it('refuses the page to every role but the organizer', function (Role $role): void {
    $user = match ($role) {
        Role::Admin => UserFactory::new()->admin()->createOne(),
        Role::Tabulator => UserFactory::new()->tabulator()->createOne(),
        Role::Publication => UserFactory::new()->publication()->createOne(),
        default => UserFactory::new()->volunteer()->createOne(),
    };

    actingAs($user);

    expect(PublicStandingsPage::canAccess())->toBeFalse();
})->with([Role::Admin, Role::Tabulator, Role::Publication, Role::Volunteer]);

it('opens for the organizer in the organizer panel', function (): void {
    signInAsOrganizer();

    get(PublicStandingsPage::getUrl(panel: 'organizer'))->assertOk();
});

it('limits how often one organizer can change the curtain', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    signInAsOrganizer();
    $page = Livewire::test(PublicStandingsPage::class);

    foreach (range(1, 6) as $attempt) {
        $page->callAction('hide', ['mode' => 'curtain', 'headline' => 'Results soon '.$attempt]);
    }

    $page->callAction('hide', ['mode' => 'curtain', 'headline' => 'One too many'])
        ->assertNotified('Too many changes');

    expect(StandingsCurtain::query()->sole()->headline)->toBe('Results soon 6')
        ->and(AuditRows::all('standings.curtain_updated'))->toHaveCount(5);
});

it('is gone from the tabulator panel', function (): void {
    actingAs(UserFactory::new()->tabulator()->createOne());

    get('/tabulator/public-standings')->assertNotFound();
    get(AdditionsPage::getUrl(panel: 'tabulator'))->assertOk()->assertDontSee('public-standings');
});

it('sits in the organizer Results group after the Standings page', function (): void {
    signInAsOrganizer();

    get('/organizer')->assertOk()->assertSee('/organizer/public-standings');

    expect(PublicStandingsPage::getNavigationGroup())->toBe(PanelNavigationGroup::Results)
        ->and(PublicStandingsPage::getNavigationSort())->toBe(5);
});

it('schedules the end-of-day curtain with the follow link and describes it on the page', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    signInAsOrganizer();

    Livewire::test(PublicStandingsPage::class)
        ->assertSee('No end-of-day curtain is scheduled')
        ->mountAction('schedule')
        ->assertActionDataSet(['hide_after_last_event' => false, 'hide_at' => null, 'headline' => CurtainData::DEFAULT_HEADLINE])
        ->setActionData(['hide_after_last_event' => true, 'hide_at' => '18:30', 'mode' => 'curtain', 'headline' => 'Results tonight', 'message' => '', 'follow_url' => 'https://www.facebook.com/thevoicepublication'])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertNotified('Curtain schedule saved')
        ->assertSee('End-of-day curtain scheduled')
        ->assertSee('Hides once a day after the last scored event of the day is final or at 18:30 Manila time');

    $schedule = CurtainSchedule::query()->sole();

    expect($schedule->hide_after_last_event)->toBeTrue()
        ->and($schedule->hide_at)->toBe('18:30')
        ->and($schedule->follow_url)->toBe('https://www.facebook.com/thevoicepublication')
        ->and(AuditRows::all('standings.curtain_schedule_updated'))->toHaveCount(1);
});

it('refuses a follow link outside the allowed Facebook hosts in one plain sentence', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    signInAsOrganizer();

    Livewire::test(PublicStandingsPage::class)
        ->mountAction('hide')
        ->setActionData(['mode' => 'curtain', 'headline' => 'Results tonight', 'follow_url' => 'https://evil.example/phish'])
        ->callMountedAction()
        ->assertNotified();

    expect(StandingsCurtain::query()->count())->toBe(0);
});

it('carries the saved follow link into the hide form', function (): void {
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    CurtainSchedule::factory()->forEdition($world->editionId)->createOne(['follow_url' => 'https://fb.me/tvp']);
    signInAsOrganizer();

    Livewire::test(PublicStandingsPage::class)
        ->mountAction('hide')
        ->assertActionDataSet(['follow_url' => 'https://fb.me/tvp']);
});

it('shows and hides the public category filter after a confirmation and says which way it is', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    signInAsOrganizer();

    Livewire::test(PublicStandingsPage::class)
        ->assertSee('The category filter is off')
        ->assertActionHasLabel('categoryFilter', 'Show the category filter')
        ->callAction('categoryFilter')
        ->assertNotified('Category filter shown on the public page')
        ->assertSee('The category filter is on')
        ->assertActionHasLabel('categoryFilter', 'Hide the category filter')
        ->callAction('categoryFilter')
        ->assertNotified('Category filter hidden from the public page')
        ->assertSee('The category filter is off');

    expect(AuditRows::all('settings.updated'))->toHaveCount(2)
        ->and(Releases::latestPayload())->not->toHaveKey('categories');
});
