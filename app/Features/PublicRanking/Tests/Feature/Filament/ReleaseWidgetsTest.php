<?php

declare(strict_types=1);

use App\Features\PublicRanking\Filament\Jpg\Widgets\ReleaseStatusWidget as JpgReleaseStatusWidget;
use App\Features\PublicRanking\Filament\Ssg\Widgets\UpcomingReleasesWidget as SsgUpcomingReleasesWidget;
use App\Features\PublicRanking\Filament\Tvp\Widgets\ReleaseStatusWidget as TvpReleaseStatusWidget;
use App\Features\PublicRanking\Filament\Tvp\Widgets\UpcomingReleasesWidget as TvpUpcomingReleasesWidget;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Enums\StandingView;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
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
        Role::JpgAdmin => $factory->jpgAdmin()->createOne(),
        Role::SsgOfficer => $factory->ssgOfficer()->createOne(),
        Role::CoaMember => $factory->coaMember()->createOne(),
        Role::TvpStaff => $factory->tvpStaff()->createOne(),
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
    'ssg widget' => [SsgUpcomingReleasesWidget::class, Role::SsgOfficer, 'ssg'],
    'tvp widget' => [TvpUpcomingReleasesWidget::class, Role::TvpStaff, 'tvp'],
]);

it('lists the earliest release first and says when one is already due', function (): void {
    releaseWidgetSignIn(Role::TvpStaff, 'tvp');
    $world = PublicRankingWorld::activeReal();
    releaseWidgetApprove($world, 'Volleyball', '2026-12-14 10:00:00');
    releaseWidgetApprove($world, 'Basketball', '2026-12-14 07:55:00');
    releaseWidgetRecompute($world);

    releaseWidget(TvpUpcomingReleasesWidget::class)
        ->assertSeeInOrder(['Basketball', 'Volleyball'])
        ->assertSee('Due 5 minutes ago, goes out on the next release run')
        ->assertSee('Goes out in 2 hours');
});

it('leaves out a final ranking that was already released', function (): void {
    releaseWidgetSignIn(Role::TvpStaff, 'tvp');
    $world = PublicRankingWorld::activeReal();
    $released = $world->event('Chess');
    $world->approve($released, ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'), publishedAt: FixtureStandings::at('2026-12-14 07:30:00'));
    releaseWidgetApprove($world, 'Basketball', '2026-12-14 09:00:00');
    releaseWidgetRecompute($world);

    releaseWidget(TvpUpcomingReleasesWidget::class)
        ->assertSee('Basketball')
        ->assertDontSee('Chess');
});

it('says so when nothing waits for release', function (): void {
    releaseWidgetSignIn(Role::SsgOfficer, 'ssg');
    PublicRankingWorld::activeReal();

    releaseWidget(SsgUpcomingReleasesWidget::class)
        ->assertSee('Nothing is waiting for release')
        ->assertSee('An approved final ranking is listed here until the release run publishes it.')
        ->assertDontSeeHtml('fi-ta-empty-state-icon-bg');
});

it('says so when no edition is current', function (): void {
    releaseWidgetSignIn(Role::SsgOfficer, 'ssg');

    releaseWidget(SsgUpcomingReleasesWidget::class)->assertSee('No current edition');
});

it('says a rehearsal edition is never published', function (): void {
    releaseWidgetSignIn(Role::TvpStaff, 'tvp');
    $world = PublicRankingWorld::activeRehearsal();
    releaseWidgetApprove($world, 'Basketball', '2026-12-14 09:00:00');
    releaseWidgetRecompute($world);

    releaseWidget(TvpUpcomingReleasesWidget::class)
        ->assertSee('Upcoming releases')->assertDontSee('(Rehearsal)')
        ->assertSee('Approved final rankings waiting for the public release.')
        ->assertDontSee('Rehearsal edition.')
        ->assertSee('Rehearsal editions are not published')
        ->assertDontSee('Goes out in');
});

it('loads once without polling', function (): void {
    releaseWidgetSignIn(Role::TvpStaff, 'tvp');
    PublicRankingWorld::activeReal();

    releaseWidget(TvpUpcomingReleasesWidget::class)->assertDontSeeHtml('wire:poll');
});

it('links to the public ranking page', function (): void {
    releaseWidgetSignIn(Role::TvpStaff, 'tvp');
    PublicRankingWorld::activeReal();

    releaseWidget(TvpUpcomingReleasesWidget::class)->assertSee('Open public ranking page');
});

it('shows the upcoming releases to the SSG officer and TVP staff only', function (Role $role, bool $allowed): void {
    releaseWidgetSignIn($role, 'tvp');

    expect(TvpUpcomingReleasesWidget::canView())->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, false],
    'ssg_officer' => [Role::SsgOfficer, true],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the upcoming releases to the other roles', function (Role $role): void {
    releaseWidgetSignIn($role, 'tvp');

    releaseWidget(TvpUpcomingReleasesWidget::class)->assertForbidden();
})->with([Role::JpgAdmin, Role::CoaMember, Role::Volunteer]);

it('refuses the upcoming releases to a guest', function (): void {
    Filament::setCurrentPanel('tvp');

    expect(TvpUpcomingReleasesWidget::canView())->toBeFalse();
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
    'tvp widget' => [TvpReleaseStatusWidget::class, Role::TvpStaff, 'tvp'],
    'jpg widget' => [JpgReleaseStatusWidget::class, Role::JpgAdmin, 'jpg'],
]);

it('warns when a due release has not gone out yet', function (string $releaseAt, string $label): void {
    releaseWidgetSignIn(Role::JpgAdmin, 'jpg');
    $world = PublicRankingWorld::activeReal();
    releaseWidgetApprove($world, 'Basketball', $releaseAt);
    releaseWidgetRecompute($world);

    releaseWidget(JpgReleaseStatusWidget::class)
        ->assertSee($label)
        ->assertSee('the oldest waiting release was due');
})->with([
    'within the lag alert' => ['2026-12-14 07:58:00', 'Release due'],
    'past the lag alert' => ['2026-12-14 07:50:00', 'Release late'],
]);

it('says nothing was released yet before the first release', function (): void {
    releaseWidgetSignIn(Role::TvpStaff, 'tvp');
    PublicRankingWorld::activeReal();

    releaseWidget(TvpReleaseStatusWidget::class)
        ->assertSee('None yet')
        ->assertSee('No release has run yet.')
        ->assertSee('Nothing released yet')
        ->assertSee('0 of 0');
});

it('reports a rehearsal edition as not published', function (): void {
    releaseWidgetSignIn(Role::TvpStaff, 'tvp');
    $world = PublicRankingWorld::activeRehearsal();
    releaseWidgetApprove($world, 'Basketball', '2026-12-14 07:00:00');
    releaseWidgetRecompute($world);

    releaseWidget(TvpReleaseStatusWidget::class)
        ->assertSee('Release status')->assertDontSee('(Rehearsal)')
        ->assertSee('Rehearsal editions are not published.')
        ->assertSee('Not published')
        ->assertSee('1 approved final ranking stays off the public page.')
        ->assertDontSee('Snapshot freshness')
        ->assertDontSee('Rehearsal edition.')
        ->assertDontSee('Release late');
});

it('says so when no edition is current for the release status', function (): void {
    releaseWidgetSignIn(Role::TvpStaff, 'tvp');

    releaseWidget(TvpReleaseStatusWidget::class)
        ->assertSee('Unavailable')
        ->assertSee('There is no current edition to report on.');
});

it('refreshes the release status every thirty seconds', function (): void {
    releaseWidgetSignIn(Role::TvpStaff, 'tvp');
    PublicRankingWorld::activeReal();

    releaseWidget(TvpReleaseStatusWidget::class)->assertSeeHtml('wire:poll.30s');
});

it('shows the release status to the JPG administrator and TVP staff only', function (Role $role, bool $allowed): void {
    releaseWidgetSignIn($role, 'tvp');

    expect(TvpReleaseStatusWidget::canView())->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, false],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses the release status to the other roles', function (Role $role): void {
    releaseWidgetSignIn($role, 'jpg');

    releaseWidget(JpgReleaseStatusWidget::class)->assertForbidden();
})->with([Role::SsgOfficer, Role::CoaMember, Role::Volunteer]);

it('puts the release widgets in the order of each dashboard', function (): void {
    expect(TvpReleaseStatusWidget::getSort())->toBe(10)
        ->and(TvpUpcomingReleasesWidget::getSort())->toBe(20)
        ->and(SsgUpcomingReleasesWidget::getSort())->toBe(20)
        ->and(JpgReleaseStatusWidget::getSort())->toBe(20);
});

it('registers each widget in its own panels only', function (string $panel, string $widget, bool $registered): void {
    expect(in_array($widget, Filament::getPanel($panel)->getWidgets(), true))->toBe($registered);
})->with([
    'upcoming in ssg' => ['ssg', SsgUpcomingReleasesWidget::class, true],
    'upcoming in tvp' => ['tvp', TvpUpcomingReleasesWidget::class, true],
    'upcoming not in jpg' => ['jpg', TvpUpcomingReleasesWidget::class, false],
    'upcoming not in coa' => ['coa', TvpUpcomingReleasesWidget::class, false],
    'status in tvp' => ['tvp', TvpReleaseStatusWidget::class, true],
    'status in jpg' => ['jpg', JpgReleaseStatusWidget::class, true],
    'status not in ssg' => ['ssg', TvpReleaseStatusWidget::class, false],
    'status not in coa' => ['coa', JpgReleaseStatusWidget::class, false],
]);
