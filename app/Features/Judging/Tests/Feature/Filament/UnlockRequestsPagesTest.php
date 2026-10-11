<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Features\Judging\Filament\Coa\Pages\UnlockRequestsPage as CoaPage;
use App\Features\Judging\Filament\Ssg\Pages\UnlockRequestsPage as SsgPage;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingPageUsers;
use App\Features\Judging\Tests\Support\JudgingWorld;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\UnlockRequestFactory;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

it('lists the requests of the current edition for COA and SSG with the judge handle, never the name', function (string $panel, string $page, string $role): void {
    Filament::setCurrentPanel($panel);
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $ssg = UserFactory::new()->ssgOfficer()->createOne(['name' => 'Sam Santos']);
    UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->requestedBy($ssg->id)->createOne(['reason' => 'The judge locked before the last entry.']);
    $rehearsal = JudgingWorld::scene(editionId: EditionFactory::new()->rehearsal()->draft()->createOne()->id, handlePrefix: 'REH');
    UnlockRequestFactory::new()->forAssignment($rehearsal->seat()->assignmentId)->forRound($rehearsal->roundId())->createOne(['reason' => 'A request in another edition.']);
    actingAs(JudgingPageUsers::with($role));

    Livewire::test($page)
        ->assertOk()
        ->assertSee('HYS-J01')
        ->assertSee('Sam Santos')
        ->assertSee('The judge locked before the last entry.')
        ->assertSee('Waiting for COA')
        ->assertDontSee('A request in another edition.')
        ->assertDontSee('Judge 1');
})->with([
    'ssg' => ['ssg', SsgPage::class, 'ssg_officer'],
    'coa' => ['coa', CoaPage::class, 'coa_member'],
]);

it('offers the inbox to SSG and COA only', function (): void {
    expect(Route::has('filament.ssg.pages.unlock-requests'))->toBeTrue();
    expect(Route::has('filament.coa.pages.unlock-requests'))->toBeTrue();
    expect(Route::has('filament.tvp.pages.unlock-requests'))->toBeFalse();

    JudgingWorld::scene();
    actingAs(JudgingPageUsers::with('coa_member'));
    get('/ssg/unlock-requests')->assertForbidden();
    actingAs(JudgingPageUsers::with('ssg_officer'));
    get('/ssg/unlock-requests')->assertOk();
    actingAs(JudgingPageUsers::with('coa_member'));
    get('/coa/unlock-requests')->assertOk();
});

it('forbids the inbox to a volunteer', function (): void {
    Filament::setCurrentPanel('coa');
    JudgingWorld::scene();
    actingAs(UserFactory::new()->volunteer()->createOne());

    Livewire::test(CoaPage::class)->assertForbidden();
});

it('lets COA approve a request: the judge is unlocked and the request is closed with the reason', function (): void {
    Filament::setCurrentPanel('coa');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();
    $coa = JudgingPageUsers::with('coa_member');
    actingAs($coa);

    Livewire::test(CoaPage::class)
        ->callAction(TestAction::make('approve')->table((string) $request->id), ['reason' => 'SSG explained the missed entry.'])
        ->assertHasNoFormErrors()
        ->assertNotified('Request approved and judge unlocked');

    $answered = UnlockRequest::query()->sole();

    expect($answered->status)->toBe(UnlockRequestStatus::Approved);
    expect($answered->answered_by)->toBe($coa->toActorData()->id);
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->not->toBeNull();
    expect(AuditRows::count('judge.unlocked'))->toBe(1);
});

it('lets COA decline a request and keeps the judge locked', function (): void {
    Filament::setCurrentPanel('coa');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();
    actingAs(JudgingPageUsers::with('coa_member'));

    Livewire::test(CoaPage::class)
        ->callAction(TestAction::make('decline')->table((string) $request->id), ['reason' => 'The scores stand as locked.'])
        ->assertNotified('Request declined');

    expect(UnlockRequest::query()->sole()->status)->toBe(UnlockRequestStatus::Declined);
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
});

it('asks COA for a reason of ten characters and hides the answer actions once a request is answered', function (): void {
    Filament::setCurrentPanel('coa');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $pending = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();
    $answered = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->answered(UnlockRequestStatus::Declined, User::factory()->coaMember()->createOne()->id, CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'), 'The scores stand as locked.')->createOne();
    actingAs(JudgingPageUsers::with('coa_member'));

    $component = Livewire::test(CoaPage::class);

    $component->callAction(TestAction::make('approve')->table((string) $pending->id), ['reason' => 'short'])->assertHasFormErrors(['reason']);
    Livewire::test(CoaPage::class)->callAction(TestAction::make('decline')->table((string) $pending->id), ['reason' => null])->assertHasFormErrors(['reason' => 'required']);
    Livewire::test(CoaPage::class)->assertActionHidden(TestAction::make('approve')->table((string) $answered->id));
    Livewire::test(CoaPage::class)->assertActionHidden(TestAction::make('decline')->table((string) $answered->id));
    Livewire::test(CoaPage::class)->assertActionVisible(TestAction::make('approve')->table((string) $pending->id));

    expect(UnlockRequest::query()->whereKey($pending->id)->sole()->status)->toBe(UnlockRequestStatus::Pending);
});

it('tells COA when the request cannot be approved any more', function (): void {
    Filament::setCurrentPanel('coa');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();
    actingAs(JudgingPageUsers::with('coa_member'));

    Livewire::test(CoaPage::class)
        ->callAction(TestAction::make('approve')->table((string) $request->id), ['reason' => 'SSG explained the missed entry.'])
        ->assertNotified('Validation failed');

    expect(UnlockRequest::query()->sole()->status)->toBe(UnlockRequestStatus::Pending);
});

it('gives SSG no way to answer a request', function (): void {
    Filament::setCurrentPanel('ssg');
    $scene = JudgingWorld::scene();
    $request = UnlockRequestFactory::new()->forAssignment($scene->seat()->assignmentId)->forRound($scene->roundId())->createOne();
    actingAs(JudgingPageUsers::with('ssg_officer'));

    $component = Livewire::test(SsgPage::class);

    $component->assertActionDoesNotExist(TestAction::make('approve')->table((string) $request->id));
    $component->assertActionDoesNotExist(TestAction::make('decline')->table((string) $request->id));
});

it('pages through the requests twenty five at a time, the waiting ones first', function (): void {
    Filament::setCurrentPanel('coa');
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    for ($number = 1; $number <= 27; $number++) {
        UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne(['reason' => "Request number {$number} of the day."]);
    }

    UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->answered(UnlockRequestStatus::Declined, User::factory()->coaMember()->createOne()->id, CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'), 'The scores stand as locked.')->createOne(['reason' => 'An old request.']);
    actingAs(JudgingPageUsers::with('coa_member'));

    $first = Livewire::test(CoaPage::class);

    $first->assertCountTableRecords(28);
    $first->assertSee('Request number 27 of the day.');
    $first->assertSee('Request number 3 of the day.');
    $first->assertDontSee('Request number 2 of the day.');
    $first->assertDontSee('An old request.');

    $second = Livewire::test(CoaPage::class)->call('gotoPage', 2);

    $second->assertSee('Request number 2 of the day.');
    $second->assertSee('Request number 1 of the day.');
    $second->assertSee('An old request.');
    $second->assertDontSee('Request number 27 of the day.');
});

it('encodes markup in a reason', function (): void {
    Filament::setCurrentPanel('coa');
    $scene = JudgingWorld::scene();
    UnlockRequestFactory::new()->forAssignment($scene->seat()->assignmentId)->forRound($scene->roundId())->createOne(['reason' => '<script>alert(1)</script>']);
    actingAs(JudgingPageUsers::with('coa_member'));

    Livewire::test(CoaPage::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});
