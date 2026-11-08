<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Filament\Tabulator\Pages\ReviewPage;
use App\Filament\Tabulator\Pages\ReviewQueuePage;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

function verificationQueueFor(Role $role = Role::Tabulator): void
{
    actingAs(Users::with($role));
}

it('lists the waiting results oldest first with their facts', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $volunteer = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Volunteer']);
    $first = VerificationWorld::event();
    $second = VerificationWorld::event();
    $older = VerificationWorld::version($first, createdBy: $volunteer->id, submittedAt: CarbonImmutable::parse('2026-12-14 05:20:00', 'UTC'));
    $newer = VerificationWorld::version($second, submittedAt: CarbonImmutable::parse('2026-12-14 05:50:00', 'UTC'));
    verificationQueueFor();

    $component = Livewire::test(ReviewQueuePage::class)
        ->assertOk()
        ->assertSee('Vic Volunteer')
        ->assertSee('Final ranking')
        ->assertSee('40 min')
        ->assertSee('10 min');

    $component->assertSeeInOrder(['40 min', '10 min']);
    $component->assertCanSeeTableRecords([(string) $older, (string) $newer]);
});

it('shows each waiting result on the result path at the verification checkpoint', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(name: 'Basketball Men'));
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(ReviewQueuePage::class)
        ->assertSee('Submitted')
        ->assertSeeHtml('data-result-path="2"')
        ->assertSeeHtml('aria-current="step"');
});

it('leaves out results that are not waiting for COA and results of other editions', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $waiting = VerificationWorld::version($event);
    $approved = VerificationWorld::version(VerificationWorld::event(), VersionState::Approved);
    $rehearsalEvent = VerificationWorld::event(EditionFactory::new()->rehearsal()->active()->createOne()->id);
    $foreign = VerificationWorld::version($rehearsalEvent);
    verificationQueueFor();

    Livewire::test(ReviewQueuePage::class)
        ->assertCanSeeTableRecords([(string) $waiting])
        ->assertCanNotSeeTableRecords([(string) $approved, (string) $foreign]);
});

it('shows the member who holds a claim', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $holder = UserFactory::new()->tabulator()->createOne(['name' => 'Carla Tabulator']);
    VerificationWorld::open($holder->toActorData(), $versionId);
    verificationQueueFor();

    Livewire::test(ReviewQueuePage::class)
        ->assertSee('Carla Tabulator until 14:10')
        ->assertSee('Under review');
});

it('filters by category, event, state and volunteer', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $alpha = VerificationWorld::event();
    $beta = VerificationWorld::event();
    $vic = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Volunteer']);
    $alphaVersion = VerificationWorld::version($alpha, createdBy: $vic->id);
    $betaVersion = VerificationWorld::version($beta);
    VerificationWorld::open(Users::tabulator(), $betaVersion);
    verificationQueueFor();

    Livewire::test(ReviewQueuePage::class)
        ->filterTable('event_id', (string) $alpha->eventId)
        ->assertCanSeeTableRecords([(string) $alphaVersion])
        ->assertCanNotSeeTableRecords([(string) $betaVersion])
        ->removeTableFilters()
        ->filterTable('state', VersionState::UnderReview->value)
        ->assertCanSeeTableRecords([(string) $betaVersion])
        ->assertCanNotSeeTableRecords([(string) $alphaVersion])
        ->removeTableFilters()
        ->filterTable('volunteer_id', (string) $vic->id)
        ->assertCanSeeTableRecords([(string) $alphaVersion])
        ->assertCanNotSeeTableRecords([(string) $betaVersion]);
});

it('pages the queue at 25 rows', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $ids = [];

    foreach (range(1, 27) as $minute) {
        $ids[] = VerificationWorld::version(VerificationWorld::event(entries: 1), submittedAt: CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC')->addMinutes($minute));
    }

    verificationQueueFor();

    Livewire::test(ReviewQueuePage::class)
        ->assertCanSeeTableRecords(array_map(strval(...), array_slice($ids, 0, 25)))
        ->assertCanNotSeeTableRecords(array_map(strval(...), array_slice($ids, 25)))
        ->call('gotoPage', 2)
        ->assertCanSeeTableRecords(array_map(strval(...), array_slice($ids, 25)));
});

it('opens a result from the queue and sends the member to its review page', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $tabulator = Users::with(Role::Tabulator);
    actingAs($tabulator);

    Livewire::test(ReviewQueuePage::class)
        ->callTableAction('open', (string) $versionId)
        ->assertHasNoTableActionErrors()
        ->assertRedirect(ReviewPage::getUrl(['version' => $versionId]));

    expect(Claim::query()->sole()->claimed_by)->toBe($tabulator->toActorData()->id);
    expect(AuditRows::actions())->toBe(['result.opened']);
});

it('tells the second member that the result was already opened', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    VerificationWorld::open(Users::tabulator(), $versionId);
    verificationQueueFor();

    Livewire::test(ReviewQueuePage::class)
        ->callTableAction('open', (string) $versionId)
        ->assertNotified('Already handled');

    expect(Claim::query()->count())->toBe(1);
});

it('shows a badge with the number of waiting results and warns when the oldest is overdue', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    VerificationWorld::version($event, submittedAt: CarbonImmutable::parse('2026-12-14 05:15:00', 'UTC'));
    VerificationWorld::version($event, number: 2, submittedAt: CarbonImmutable::parse('2026-12-14 05:55:00', 'UTC'));
    verificationQueueFor();

    expect(ReviewQueuePage::getNavigationBadge())->toBe('2');
    expect(ReviewQueuePage::getNavigationBadgeColor())->toBe('warning');
});

it('keeps the badge calm while every waiting result is younger than the queue age threshold', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(), submittedAt: CarbonImmutable::parse('2026-12-14 05:55:00', 'UTC'));
    verificationQueueFor();

    expect(ReviewQueuePage::getNavigationBadge())->toBe('1');
    expect(ReviewQueuePage::getNavigationBadgeColor())->toBe('primary');
});

it('shows no badge when nothing waits or the member is not COA', function (): void {
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    VerificationWorld::version(VerificationWorld::event(), submittedAt: CarbonImmutable::parse('2026-12-14 05:15:00', 'UTC'));

    verificationQueueFor(Role::Organizer);
    expect(ReviewQueuePage::getNavigationBadge())->toBeNull();

    verificationQueueFor();
    expect(ReviewQueuePage::getNavigationBadge())->not->toBeNull();
});

it('opens at its panel address for COA and turns every other role away', function (): void {
    VerificationWorld::event();

    get('/tabulator/queue')->assertRedirect('/tabulator/login');

    verificationQueueFor();
    get('/tabulator/queue')->assertOk()->assertSee('Verification queue');

    foreach ([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer] as $role) {
        verificationQueueFor($role);
        get('/tabulator/queue')->assertForbidden();
    }
});

it('refuses every role but COA even when the page is mounted directly', function (Role $role): void {
    VerificationWorld::event();
    verificationQueueFor($role);

    Livewire::test(ReviewQueuePage::class)->assertForbidden();
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('asks for an active edition before it shows a queue', function (): void {
    verificationQueueFor();

    Livewire::test(ReviewQueuePage::class)->assertSee('There is no active or selected edition');
});
