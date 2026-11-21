<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Models\StandingsCurtain;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Filament\Tabulator\Pages\PublicStandingsPage;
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
    Filament::setCurrentPanel('tabulator');
});

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function signInAsTabulator(): void
{
    actingAs(UserFactory::new()->tabulator()->createOne());
}

function hideFromThePage(CurtainMode $mode, string $headline, ?string $message = null): void
{
    resolve(HideStandingsAction::class)->execute(Releases::staff('tabulator'), new CurtainData($mode, $headline, $message));
}

it('hides the public standings from the page with the default headline', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    signInAsTabulator();

    Livewire::test(PublicStandingsPage::class)
        ->assertSee('are shown')
        ->assertActionVisible('hide')
        ->assertActionHidden('reveal')
        ->mountAction('hide')
        ->assertActionDataSet(['mode' => CurtainMode::Curtain, 'headline' => CurtainData::DEFAULT_HEADLINE])
        ->setActionData(['mode' => 'anonymous', 'headline' => '  Who leads?  ', 'message' => "Covered Court 1\r\nat 16:00", 'reveal_at' => '2026-12-14 17:30:00'])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertNotified('Public standings hidden');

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
    signInAsTabulator();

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
    signInAsTabulator();

    Livewire::test(PublicStandingsPage::class)
        ->callAction('hide', ['mode' => 'curtain', 'headline' => 'Results soon', 'reveal_at' => '2026-12-14 15:00:00'])
        ->assertNotified('Validation failed');

    expect(StandingsCurtain::query()->count())->toBe(0);
});

it('escapes a headline and message that look like HTML', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    hideFromThePage(CurtainMode::Curtain, '<b>Results</b> soon', '<script>alert(1)</script>');
    signInAsTabulator();

    Livewire::test(PublicStandingsPage::class)
        ->assertSeeHtml('&lt;b&gt;Results&lt;/b&gt; soon')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('says so and offers no action when there is no public edition', function (): void {
    PublicRankingWorld::activeRehearsal();
    signInAsTabulator();

    Livewire::test(PublicStandingsPage::class)
        ->assertSee('There is no public edition')
        ->assertActionHidden('hide')
        ->assertActionHidden('reveal');
});

it('refuses the page to every role but the tabulator', function (Role $role): void {
    $user = match ($role) {
        Role::Admin => UserFactory::new()->admin()->createOne(),
        Role::Organizer => UserFactory::new()->organizer()->createOne(),
        Role::Publication => UserFactory::new()->publication()->createOne(),
        default => UserFactory::new()->volunteer()->createOne(),
    };

    actingAs($user);

    expect(PublicStandingsPage::canAccess())->toBeFalse();
})->with([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer]);

it('opens for the tabulator in the tabulator panel', function (): void {
    signInAsTabulator();

    get(PublicStandingsPage::getUrl(panel: 'tabulator'))->assertOk();
});

it('limits how often one tabulator can change the curtain', function (): void {
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    signInAsTabulator();
    $page = Livewire::test(PublicStandingsPage::class);

    foreach (range(1, 6) as $attempt) {
        $page->callAction('hide', ['mode' => 'curtain', 'headline' => 'Results soon '.$attempt]);
    }

    $page->callAction('hide', ['mode' => 'curtain', 'headline' => 'One too many'])
        ->assertNotified('Too many changes');

    expect(StandingsCurtain::query()->sole()->headline)->toBe('Results soon 6')
        ->and(AuditRows::all('standings.curtain_updated'))->toHaveCount(5);
});
