<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Filament\Organizer\Pages\VerificationActivityPage as OrganizerActivityPage;
use App\Filament\Publication\Pages\VerificationActivityPage as PublicationActivityPage;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\DecisionFactory;
use Database\Factories\EditionFactory;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

dataset('verification activity pages', fn (): array => [
    'organizer' => ['organizer', OrganizerActivityPage::class, Role::Organizer],
    'publication' => ['publication', PublicationActivityPage::class, Role::Publication],
]);

dataset('every decision activity page', fn (): array => [
    'publication' => ['publication', PublicationActivityPage::class, Role::Publication],
]);

it('shows what COA decided, newest first, with the reason or the note', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event, VersionState::Rejected);
    $tabulator = UserFactory::new()->tabulator()->createOne(['name' => 'Carla Tabulator']);
    DecisionFactory::new()->forVersion($versionId)->decidedBy($tabulator->id)->rejected('The sheet does not match the ranks.')->at(CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC'))->createOne();
    DecisionFactory::new()->forVersion($versionId)->decidedBy($tabulator->id)->note('Referee confirmed the final order.')->at(CarbonImmutable::parse('2026-12-14 05:30:00', 'UTC'))->createOne();
    actingAs(Users::with($role));

    Livewire::test($page)
        ->assertOk()
        ->assertSeeInOrder(['Referee confirmed the final order.', 'The sheet does not match the ranks.'])
        ->assertSee('Carla Tabulator')
        ->assertSee('Final ranking, version 1')
        ->assertSee('Note')
        ->assertSee('Rejected')
        ->assertSee('13:30');
})->with('every decision activity page');

it('shows a system decision as done by the system', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    DecisionFactory::new()->forVersion($versionId)->decidedBy(null)->of(VerificationDecision::ClaimExpired, VersionState::UnderReview, VersionState::Submitted, 'The claim expired.')->createOne();
    actingAs(Users::with($role));

    Livewire::test($page)->assertSee('System')->assertSee('Claim released');
})->with('every decision activity page');

it('can be narrowed to the COA notes', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    DecisionFactory::new()->forVersion($versionId)->rejected('The sheet does not match the ranks.')->createOne();
    DecisionFactory::new()->forVersion($versionId)->note('Referee confirmed the final order.')->createOne();
    actingAs(Users::with($role));

    Livewire::test($page)
        ->filterTable('kind', 'notes')
        ->assertSee('Referee confirmed the final order.')
        ->assertDontSee('The sheet does not match the ranks.');
})->with('every decision activity page');

it('encodes a note and never renders it as markup', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    $event = VerificationWorld::event();
    DecisionFactory::new()->forVersion(VerificationWorld::version($event))->note('<script>alert(1)</script>')->createOne();
    actingAs(Users::with($role));

    Livewire::test($page)->assertDontSeeHtml('<script>alert(1)</script>');
})->with('every decision activity page');

it('only shows decisions of events of the current edition', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    $own = VerificationWorld::event();
    $foreign = VerificationWorld::event(EditionFactory::new()->rehearsal()->active()->createOne()->id);
    DecisionFactory::new()->forVersion(VerificationWorld::version($own))->note('A note on the real edition.')->createOne();
    DecisionFactory::new()->forVersion(VerificationWorld::version($foreign))->note('A note on the rehearsal.')->createOne();
    actingAs(Users::with($role));

    Livewire::test($page)
        ->assertSee('A note on the real edition.')
        ->assertDontSee('A note on the rehearsal.');
})->with('every decision activity page');

it('pages the decisions at 25 rows', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    $versionId = VerificationWorld::version(VerificationWorld::event());

    foreach (range(1, 27) as $number) {
        DecisionFactory::new()->forVersion($versionId)->note(sprintf('Note number %02d', $number))->createOne();
    }

    actingAs(Users::with($role));

    Livewire::test($page)
        ->assertSee('Note number 27')
        ->assertSee('Note number 03')
        ->assertDontSee('Note number 02')
        ->call('gotoPage', 2)
        ->assertSee('Note number 02')
        ->assertSee('Note number 01');
})->with('every decision activity page');

it('opens at its panel address for its own role and turns the others away', function (string $panel, string $page, Role $role): void {
    VerificationWorld::event();

    get("/{$panel}/tabulator-activity")->assertRedirect("/{$panel}/login");

    actingAs(Users::with($role));
    get("/{$panel}/tabulator-activity")->assertOk()->assertSee('COA activity');

    foreach ([Role::Admin, Role::Tabulator, Role::Publication, Role::Organizer, Role::Volunteer] as $other) {
        if ($other === $role) {
            continue;
        }

        actingAs(Users::with($other));
        get("/{$panel}/tabulator-activity")->assertForbidden();
    }
})->with('verification activity pages');

it('shows the page to nobody who cannot read decisions', function (string $panel, string $page): void {
    Filament::setCurrentPanel($panel);
    VerificationWorld::event();
    actingAs(Users::with(Role::Volunteer));

    Livewire::test($page)->assertForbidden();
})->with([
    'organizer' => ['organizer', OrganizerActivityPage::class],
    'publication' => ['publication', PublicationActivityPage::class],
]);

it('shows SSG only the approvals, corrections and locks, never a rejection, a note or a claim', function (): void {
    Filament::setCurrentPanel('organizer');
    VerificationWorld::freezeClock('2026-12-14 06:00:00');
    $event = VerificationWorld::event();
    $rejectedId = VerificationWorld::version($event, VersionState::Rejected);
    $approvedId = VerificationWorld::version($event, VersionState::Approved, number: 2);
    DecisionFactory::new()->forVersion($rejectedId)->rejected('The sheet does not match the ranks.')->createOne();
    DecisionFactory::new()->forVersion($rejectedId)->note('Referee is checking the order.')->createOne();
    DecisionFactory::new()->forVersion($rejectedId)->of(VerificationDecision::Opened, VersionState::Submitted, VersionState::UnderReview)->createOne();
    DecisionFactory::new()->forVersion($approvedId)->of(VerificationDecision::Approved, VersionState::UnderReview, VersionState::Approved, 'Matches the sheet.')->createOne();
    actingAs(Users::with(Role::Organizer));

    Livewire::test(OrganizerActivityPage::class)
        ->assertOk()
        ->assertSee('Matches the sheet.')
        ->assertSee('Final ranking, version 2')
        ->assertDontSee('The sheet does not match the ranks.')
        ->assertDontSee('Referee is checking the order.')
        ->assertDontSee('version 1')
        ->assertCountTableRecords(1);
});
