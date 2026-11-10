<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\EventFixture;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Filament\Tabulator\Pages\EventLifecyclePage;
use App\Filament\Tabulator\Pages\ReviewPage;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

function verificationLifecycleEvent(string $name): EventFixture
{
    return VerificationWorld::event(name: $name);
}

it('derives the stage of each event from its sessions and versions', function (): void {
    VerificationWorld::freezeClock('2026-12-14 08:00:00');
    $waiting = VerificationWorld::event(name: 'Alpha scheduled', session: ['2026-12-15 02:00:00', '2026-12-15 04:00:00']);
    $over = verificationLifecycleEvent('Bravo awaiting');
    $submitted = verificationLifecycleEvent('Charlie submitted');
    VerificationWorld::version($submitted);
    $reviewing = verificationLifecycleEvent('Delta reviewing');
    VerificationWorld::version($reviewing, VersionState::UnderReview);
    $approved = verificationLifecycleEvent('Echo approved');
    $approvedVersion = VerificationWorld::version($approved, VersionState::Approved);
    VerificationWorld::point($approved->eventId, $approvedVersion);
    $published = verificationLifecycleEvent('Foxtrot published');
    $publishedVersion = VerificationWorld::version($published, VersionState::Approved, publishedAt: CarbonImmutable::parse('2026-12-14 07:00:00', 'UTC'));
    VerificationWorld::point($published->eventId, $publishedVersion);
    $locked = VerificationWorld::event(name: 'Golf locked', locked: true);
    $lockedVersion = VerificationWorld::version($locked, VersionState::Locked);
    VerificationWorld::point($locked->eventId, $lockedVersion);
    $reopened = verificationLifecycleEvent('Hotel reopened');
    $reopenedFrom = VerificationWorld::version($reopened, VersionState::Approved);
    VerificationWorld::point($reopened->eventId, $reopenedFrom);
    VerificationWorld::version($reopened, VersionState::Reopened, number: 2, reopenedFrom: $reopenedFrom);
    actingAs(Users::with(Role::Tabulator));

    $component = Livewire::test(EventLifecyclePage::class)->assertOk();

    foreach ([
        $waiting->eventId => 'Scheduled',
        $over->eventId => 'Awaiting result',
        $submitted->eventId => 'Submitted',
        $reviewing->eventId => 'Under review',
        $approved->eventId => 'Approved',
        $published->eventId => 'Published',
        $locked->eventId => 'Locked',
        $reopened->eventId => 'Under review',
    ] as $eventId => $stage) {
        $component->assertTableColumnStateSet('stage', $stage, (string) $eventId);
    }
});

it('offers lock only for approved or published events and reopen for every official one', function (): void {
    VerificationWorld::freezeClock('2026-12-14 08:00:00');
    $approved = verificationLifecycleEvent('Echo approved');
    VerificationWorld::point($approved->eventId, VerificationWorld::version($approved, VersionState::Approved));
    $locked = VerificationWorld::event(name: 'Golf locked', locked: true);
    VerificationWorld::point($locked->eventId, VerificationWorld::version($locked, VersionState::Locked));
    $submitted = verificationLifecycleEvent('Charlie submitted');
    VerificationWorld::version($submitted);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)
        ->assertTableActionVisible('lock', (string) $approved->eventId)
        ->assertTableActionVisible('reopen', (string) $approved->eventId)
        ->assertTableActionHidden('lock', (string) $locked->eventId)
        ->assertTableActionVisible('reopen', (string) $locked->eventId)
        ->assertTableActionHidden('lock', (string) $submitted->eventId)
        ->assertTableActionHidden('reopen', (string) $submitted->eventId)
        ->assertTableActionVisible('review', (string) $submitted->eventId);
});

it('says not published for an official result that the tabulator withheld', function (): void {
    $withheld = verificationLifecycleEvent('Echo withheld');
    $versionId = VerificationWorld::version($withheld, VersionState::Approved);
    DB::table('result_versions')->where('id', $versionId)->update(['release_at' => null]);
    VerificationWorld::point($withheld->eventId, $versionId);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)
        ->assertTableColumnStateSet('release', 'Not published', (string) $withheld->eventId);
});

it('locks an event from the lifecycle page', function (): void {
    $event = verificationLifecycleEvent('Echo approved');
    $version = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $version);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)
        ->callTableAction('lock', (string) $event->eventId)
        ->assertNotified('Event locked');

    expect(VerificationWorld::stateOf($version))->toBe('locked');
    expect(VerificationWorld::lockedAt($event->eventId))->not->toBeNull();
});

it('tells COA why an event cannot be locked yet', function (): void {
    $event = verificationLifecycleEvent('Echo approved');
    $round = VerificationWorld::round($event->eventId);
    $version = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $version);
    VerificationWorld::version($event, VersionState::UnderReview, roundId: $round);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)
        ->callTableAction('lock', (string) $event->eventId)
        ->assertNotified('Cannot lock yet');

    expect(VerificationWorld::stateOf($version))->toBe('approved');
    expect(Decision::query()->count())->toBe(0);
});

it('ignores a forged lock or reopen of an event whose stage does not allow it', function (): void {
    $submitted = verificationLifecycleEvent('Charlie submitted');
    $version = VerificationWorld::version($submitted);
    actingAs(Users::with(Role::Tabulator));

    $component = Livewire::test(EventLifecyclePage::class);

    $component->call('mountTableAction', 'lock', (string) $submitted->eventId)->call('callMountedTableAction');
    $component->call('mountTableAction', 'reopen', (string) $submitted->eventId)->call('callMountedTableAction');

    expect(VerificationWorld::stateOf($version))->toBe('submitted');
    expect(VerificationWorld::lockedAt($submitted->eventId))->toBeNull();
    expect(VerificationWorld::versionCount())->toBe(1);
    expect(Decision::query()->count())->toBe(0);
});

it('reopens the official result with a justification and moves to the revision', function (): void {
    $event = verificationLifecycleEvent('Echo approved');
    $version = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $version);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)
        ->callTableAction('reopen', (string) $event->eventId, ['justification' => 'The sheet photo shows the ranks were swapped.'])
        ->assertHasNoTableActionErrors();

    $revisionId = VerificationWorld::newestVersionId($event->eventId);

    expect(VerificationWorld::stateOf($revisionId))->toBe('reopened');
    expect(AuditRows::actions())->toContain('result.reopened');
    expect(ReviewPage::getUrl(['version' => $revisionId]))->toContain("/tabulator/review/{$revisionId}");
});

it('asks for a justification of at least twenty characters', function (): void {
    $event = verificationLifecycleEvent('Echo approved');
    VerificationWorld::point($event->eventId, VerificationWorld::version($event, VersionState::Approved));
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)
        ->callTableAction('reopen', (string) $event->eventId, ['justification' => 'too short'])
        ->assertHasTableActionErrors(['justification']);

    expect(VerificationWorld::versionCount())->toBe(1);
});

it('filters by category and searches by name', function (): void {
    $categoryId = CategoryFactory::new()->createOne(['name' => 'Academics'])->id;
    $sports = verificationLifecycleEvent('Basketball final');
    $academics = VerificationWorld::event(name: 'Chess final', categoryId: $categoryId);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)
        ->filterTable('category_id', (string) $categoryId)
        ->assertCanSeeTableRecords([(string) $academics->eventId])
        ->assertCanNotSeeTableRecords([(string) $sports->eventId])
        ->removeTableFilters()
        ->searchTable('basket')
        ->assertCanSeeTableRecords([(string) $sports->eventId])
        ->assertCanNotSeeTableRecords([(string) $academics->eventId]);
});

it('pages the events at 25 rows', function (): void {
    $edition = VerificationWorld::activeEdition();
    $ids = [];

    foreach (range(1, 27) as $number) {
        $ids[] = EventFactory::new()->forEdition($edition)->createOne(['name' => sprintf('Event %02d', $number)])->id;
    }

    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)
        ->assertCanSeeTableRecords(array_map(strval(...), array_slice($ids, 0, 25)))
        ->assertCanNotSeeTableRecords(array_map(strval(...), array_slice($ids, 25)))
        ->call('gotoPage', 2)
        ->assertCanSeeTableRecords(array_map(strval(...), array_slice($ids, 25)));
});

it('leaves out the events of other editions', function (): void {
    $own = verificationLifecycleEvent('Own event');
    $rehearsal = EditionFactory::new()->rehearsal()->active()->createOne()->id;
    $foreign = VerificationWorld::event($rehearsal);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)
        ->assertCanSeeTableRecords([(string) $own->eventId])
        ->assertCanNotSeeTableRecords([(string) $foreign->eventId]);
});

it('opens at its panel address for COA and turns every other role away', function (): void {
    VerificationWorld::event();

    get('/tabulator/event-lifecycle')->assertRedirect('/tabulator/login');

    actingAs(Users::with(Role::Tabulator));
    get('/tabulator/event-lifecycle')->assertOk()->assertSee('Event lifecycle');

    foreach ([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer] as $role) {
        actingAs(Users::with($role));
        get('/tabulator/event-lifecycle')->assertForbidden();
    }
});

it('refuses every role but COA even when the page is mounted directly', function (Role $role): void {
    VerificationWorld::event();
    actingAs(Users::with($role));

    Livewire::test(EventLifecyclePage::class)->assertForbidden();
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('uses sessions only while an event has no result yet', function (): void {
    VerificationWorld::freezeClock('2026-12-14 08:00:00');
    $event = VerificationWorld::event(name: 'No end time', session: ['2026-12-14 07:00:00', null]);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(EventLifecyclePage::class)->assertTableColumnStateSet('stage', 'Awaiting result', (string) $event->eventId);
});
