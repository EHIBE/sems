<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Enums\StandingView;
use App\Filament\Admin\Widgets\ReleaseStatusWidget as AdminReleaseStatusWidget;
use App\Filament\Organizer\Widgets\UpcomingReleasesWidget as OrganizerUpcomingReleasesWidget;
use App\Filament\Publication\Widgets\ReleaseStatusWidget as PublicationReleaseStatusWidget;
use App\Filament\Publication\Widgets\UpcomingReleasesWidget as PublicationUpcomingReleasesWidget;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Settings\BrandingLabel;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
});

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function releaseWidgetSignIn(Role $role, string $panel): void
{
    $factory = UserFactory::new();

    $user = match ($role) {
        Role::SuperAdmin => $factory->superAdmin()->createOne(),
        Role::Admin => $factory->admin()->createOne(),
        Role::Organizer => $factory->organizer()->createOne(),
        Role::Tabulator => $factory->tabulator()->createOne(),
        Role::Publication => $factory->publication()->createOne(),
        Role::Volunteer => $factory->volunteer()->createOne(),
    };

    actingAs($user);
    Filament::setCurrentPanel($panel);
}

function releaseWidgetRecompute(PublicRankingWorld $world): void
{
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId, StandingView::Official);
}

/**
 * @return array<string, int>
 */
function releaseWidgetApprove(PublicRankingWorld $world, string $name, string $releaseAt): array
{
    $event = $world->event($name);
    $world->approve($event, ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at($releaseAt));

    return $event;
}

/**
 * @param  class-string<Component>|string  $widget
 * @return Testable<Component>
 */
function releaseWidget(string $widget): Testable
{
    return Livewire::test($widget);
}

it('counts a withheld final ranking as not published and keeps it out of the upcoming releases', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    $world = PublicRankingWorld::activeReal();
    $event = releaseWidgetApprove($world, 'Basketball', '2026-12-14 09:00:00');
    DB::table('result_versions')->where('event_id', $event['event'])->update(['release_at' => null]);
    releaseWidgetRecompute($world);

    releaseWidget(PublicationReleaseStatusWidget::class)
        ->assertSee('0 of 1')
        ->assertSee('0 waiting for release, 1 not published');

    releaseWidget(PublicationUpcomingReleasesWidget::class)
        ->assertDontSee('Basketball')
        ->assertSee('Nothing is waiting for release');
});

it('lists an approved final ranking that waits for its release time', function (string $widget, Role $role, string $panel): void {
    releaseWidgetSignIn($role, $panel);
    $world = PublicRankingWorld::activeReal();
    releaseWidgetApprove($world, 'Basketball', '2026-12-14 09:00:00');
    releaseWidgetRecompute($world);

    releaseWidget($widget)
        ->assertOk()
        ->assertSee('Upcoming releases')
        ->assertSee('Basketball')
        ->assertSee('Sports')
        ->assertSee('14 Dec 2026, 17:00')
        ->assertSee('Goes out in 1 hour');
})->with([
    'organizer widget' => [OrganizerUpcomingReleasesWidget::class, Role::Organizer, 'organizer'],
    'publication widget' => [PublicationUpcomingReleasesWidget::class, Role::Publication, 'publication'],
]);

it('lists the earliest release first and says when one is already due', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    $world = PublicRankingWorld::activeReal();
    releaseWidgetApprove($world, 'Volleyball', '2026-12-14 10:00:00');
    releaseWidgetApprove($world, 'Basketball', '2026-12-14 07:55:00');
    releaseWidgetRecompute($world);

    releaseWidget(PublicationUpcomingReleasesWidget::class)
        ->assertSeeInOrder(['Basketball', 'Volleyball'])
        ->assertSee('Due 5 minutes ago, goes out on the next release run')
        ->assertSee('Goes out in 2 hours');
});

it('leaves out a final ranking that was already released', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    $world = PublicRankingWorld::activeReal();
    $released = $world->event('Chess');
    $world->approve($released, ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'), publishedAt: FixtureStandings::at('2026-12-14 07:30:00'));
    releaseWidgetApprove($world, 'Basketball', '2026-12-14 09:00:00');
    releaseWidgetRecompute($world);

    releaseWidget(PublicationUpcomingReleasesWidget::class)
        ->assertSee('Basketball')
        ->assertDontSee('Chess');
});

it('says so when nothing waits for release', function (): void {
    releaseWidgetSignIn(Role::Organizer, 'organizer');
    PublicRankingWorld::activeReal();

    releaseWidget(OrganizerUpcomingReleasesWidget::class)
        ->assertSee('Nothing is waiting for release')
        ->assertSee('An approved final ranking is listed here until the release run publishes it.')
        ->assertDontSeeHtml('fi-ta-empty-state-icon-bg');
});

it('says so when no edition is current', function (): void {
    releaseWidgetSignIn(Role::Organizer, 'organizer');

    releaseWidget(OrganizerUpcomingReleasesWidget::class)->assertSee('No current edition');
});

it('says a rehearsal edition is never published', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    $world = PublicRankingWorld::activeRehearsal();
    releaseWidgetApprove($world, 'Basketball', '2026-12-14 09:00:00');
    releaseWidgetRecompute($world);

    releaseWidget(PublicationUpcomingReleasesWidget::class)
        ->assertSee('Upcoming releases')->assertDontSee('(Rehearsal)')
        ->assertSee('Approved final rankings waiting for the public release.')
        ->assertDontSee('Rehearsal edition.')
        ->assertSee('Rehearsal editions are not published')
        ->assertDontSee('Goes out in');
});

it('loads once without polling', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    PublicRankingWorld::activeReal();

    releaseWidget(PublicationUpcomingReleasesWidget::class)->assertDontSeeHtml('wire:poll');
});

it('links to the public ranking page', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    PublicRankingWorld::activeReal();

    releaseWidget(PublicationUpcomingReleasesWidget::class)->assertSee('Open public ranking page');
});

it('shows the upcoming releases to the SSG officer and TVP staff only', function (Role $role, bool $allowed): void {
    releaseWidgetSignIn($role, 'publication');

    expect(PublicationUpcomingReleasesWidget::canView())->toBe($allowed);
})->with([
    'admin' => [Role::Admin, false],
    'organizer' => [Role::Organizer, true],
    'tabulator' => [Role::Tabulator, false],
    'publication' => [Role::Publication, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the upcoming releases to the other roles', function (Role $role): void {
    releaseWidgetSignIn($role, 'publication');

    releaseWidget(PublicationUpcomingReleasesWidget::class)->assertForbidden();
})->with([Role::Admin, Role::Tabulator, Role::Volunteer]);

it('refuses the upcoming releases to a guest', function (): void {
    Filament::setCurrentPanel('publication');

    expect(PublicationUpcomingReleasesWidget::canView())->toBeFalse();
});

it('shows the release status after a release', function (string $widget, Role $role, string $panel): void {
    releaseWidgetSignIn($role, $panel);
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world, 'Basketball');
    releaseWidgetApprove($world, 'Volleyball', '2026-12-14 10:00:00');
    releaseWidgetRecompute($world);

    releaseWidget($widget)
        ->assertOk()
        ->assertSee('Release status')
        ->assertSee('Last release')
        ->assertSee('14 Dec 2026, 16:00')
        ->assertSee('Public snapshot version 1')
        ->assertSee('Snapshot freshness')
        ->assertSee('Up to date')
        ->assertSee('Results released')
        ->assertSee('1 of 2')
        ->assertSee('1 waiting for release');
})->with([
    'publication widget' => [PublicationReleaseStatusWidget::class, Role::Publication, 'publication'],
    'admin widget' => [AdminReleaseStatusWidget::class, Role::Admin, 'admin'],
]);

it('warns when a due release has not gone out yet', function (string $releaseAt, string $label): void {
    releaseWidgetSignIn(Role::Admin, 'admin');
    $world = PublicRankingWorld::activeReal();
    releaseWidgetApprove($world, 'Basketball', $releaseAt);
    releaseWidgetRecompute($world);

    releaseWidget(AdminReleaseStatusWidget::class)
        ->assertSee($label)
        ->assertSee('the oldest waiting release was due');
})->with([
    'within the lag alert' => ['2026-12-14 07:58:00', 'Release due'],
    'past the lag alert' => ['2026-12-14 07:50:00', 'Release late'],
]);

it('says nothing was released yet before the first release', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    PublicRankingWorld::activeReal();

    releaseWidget(PublicationReleaseStatusWidget::class)
        ->assertSee('None yet')
        ->assertSee('No release has run yet.')
        ->assertSee('Nothing released yet')
        ->assertSee('0 of 0');
});

it('reports a rehearsal edition as not published', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    $world = PublicRankingWorld::activeRehearsal();
    releaseWidgetApprove($world, 'Basketball', '2026-12-14 07:00:00');
    releaseWidgetRecompute($world);

    releaseWidget(PublicationReleaseStatusWidget::class)
        ->assertSee('Release status')->assertDontSee('(Rehearsal)')
        ->assertSee('Rehearsal editions are not published.')
        ->assertSee('Not published')
        ->assertSee('1 approved final ranking stays off the public page.')
        ->assertDontSee('Snapshot freshness')
        ->assertDontSee('Rehearsal edition.')
        ->assertDontSee('Release late');
});

it('says so when no edition is current for the release status', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');

    releaseWidget(PublicationReleaseStatusWidget::class)
        ->assertSee('Unavailable')
        ->assertSee('There is no current edition to report on.');
});

it('refreshes the release status every thirty seconds', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    PublicRankingWorld::activeReal();

    releaseWidget(PublicationReleaseStatusWidget::class)->assertSeeHtml('wire:poll.30s');
});

it('shows the release status to the JPG administrator and TVP staff only', function (Role $role, bool $allowed): void {
    releaseWidgetSignIn($role, 'publication');

    expect(PublicationReleaseStatusWidget::canView())->toBe($allowed);
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, false],
    'tabulator' => [Role::Tabulator, false],
    'publication' => [Role::Publication, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the release status to the other roles', function (Role $role): void {
    releaseWidgetSignIn($role, 'admin');

    releaseWidget(AdminReleaseStatusWidget::class)->assertForbidden();
})->with([Role::Organizer, Role::Tabulator, Role::Volunteer]);

it('puts the release widgets in the order of each dashboard', function (): void {
    expect(PublicationReleaseStatusWidget::getSort())->toBe(10)
        ->and(PublicationUpcomingReleasesWidget::getSort())->toBe(20)
        ->and(OrganizerUpcomingReleasesWidget::getSort())->toBe(20)
        ->and(AdminReleaseStatusWidget::getSort())->toBe(20);
});

it('registers each widget in its own panels only', function (string $panel, string $widget, bool $registered): void {
    expect(in_array($widget, Filament::getPanel($panel)->getWidgets(), true))->toBe($registered);
})->with([
    'upcoming in organizer' => ['organizer', OrganizerUpcomingReleasesWidget::class, true],
    'upcoming in publication' => ['publication', PublicationUpcomingReleasesWidget::class, true],
    'upcoming not in admin' => ['admin', PublicationUpcomingReleasesWidget::class, false],
    'upcoming not in tabulator' => ['tabulator', PublicationUpcomingReleasesWidget::class, false],
    'status in publication' => ['publication', PublicationReleaseStatusWidget::class, true],
    'status in admin' => ['admin', AdminReleaseStatusWidget::class, true],
    'status not in organizer' => ['organizer', PublicationReleaseStatusWidget::class, false],
    'status not in tabulator' => ['tabulator', AdminReleaseStatusWidget::class, false],
]);

it('warns the publication staff not to post the standings while they are hidden', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    resolve(HideStandingsAction::class)->execute(
        Releases::staff('organizer'),
        new CurtainData(CurtainMode::Anonymous, 'Who leads?', null, FixtureStandings::at('2026-12-14 08:30:00')),
    );

    releaseWidget(PublicationReleaseStatusWidget::class)
        ->assertSee('Public standings')
        ->assertSee('Hidden (Anonymous)')
        ->assertSee('Reveal at 14 Dec 2026, 16:30 Manila time. Do not post the standings until they are revealed.');
});

it('names the organizer as the one who reveals a curtain without a reveal time', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    resolve(HideStandingsAction::class)->execute(Releases::staff('organizer'), new CurtainData(CurtainMode::Curtain, 'Results soon'));

    releaseWidget(PublicationReleaseStatusWidget::class)
        ->assertSee(BrandingLabel::organizer().' reveals them from the organizer panel. Do not post the standings until they are revealed.');
});

it('says nothing about a curtain while the standings are shown', function (): void {
    releaseWidgetSignIn(Role::Publication, 'publication');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    releaseWidget(PublicationReleaseStatusWidget::class)->assertDontSee('Public standings');
});
