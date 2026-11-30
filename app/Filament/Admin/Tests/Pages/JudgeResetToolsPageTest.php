<?php

declare(strict_types=1);

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Judging\Actions\ResetJudgePinAction;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingPageUsers;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Seat;
use App\Filament\Admin\Pages\JudgeResetToolsPage;
use App\Shared\Authorization\Role;
use Database\Factories\EditionFactory;
use Database\Factories\JudgeAssignmentFactory;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\CanonicalJson;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
    Filament::setCurrentPanel('admin');
});

/**
 * @return Testable<JudgeResetToolsPage>
 */
function judgeToolsPage(): Testable
{
    return Livewire::test(JudgeResetToolsPage::class);
}

function judgeToolsLockState(Seat $seat, int $failedAttempts, ?string $lockedUntilUtc): void
{
    DB::table('judges')->where('id', $seat->judgeId)->update(['failed_attempts' => $failedAttempts, 'locked_until' => $lockedUntilUtc]);
}

function judgeToolsRemove(Seat $seat): void
{
    DB::table('judge_assignments')->where('id', $seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);
}

function judgeToolsShownPin(Seat $seat): string
{
    return resolve(CredentialVault::class)->read(CredentialKey::pin($seat->assignmentId))->value ?? '';
}

/**
 * @param  Testable<JudgeResetToolsPage>  $component
 */
function judgeToolsForge(Testable $component, string $action, Seat|int $target): void
{
    $key = $target instanceof Seat ? $target->assignmentId : $target;

    $component->call('mountAction', $action, [], ['table' => true, 'recordKey' => (string) $key]);
    $component->call('callMountedAction');
}

it('registers the page in the JPG panel only', function (): void {
    expect(Route::has('filament.admin.pages.judge-reset-tools'))->toBeTrue();
    expect(Route::has('filament.organizer.pages.judge-reset-tools'))->toBeFalse();
    expect(Route::has('filament.tabulator.pages.judge-reset-tools'))->toBeFalse();
    expect(Route::has('filament.publication.pages.judge-reset-tools'))->toBeFalse();
});

it('serves the page to the JPG admin only', function (string $role, int $status): void {
    JudgingWorld::scene();
    actingAs(JudgingPageUsers::with($role));

    get('/admin/judge-reset-tools')->assertStatus($status);
})->with([
    'admin admin' => ['admin', 200],
    'organizer' => ['organizer', 403],
    'tabulator' => ['tabulator', 403],
    'publication staff' => ['publication', 403],
    'volunteer' => ['volunteer', 403],
]);

it('sends a guest to the login page', function (): void {
    get('/admin/judge-reset-tools')->assertRedirect();
});

it('refuses the Livewire page to every role but the JPG admin', function (string $role): void {
    JudgingWorld::scene();
    actingAs(JudgingPageUsers::with($role));

    judgeToolsPage()->assertForbidden();
})->with(['organizer', 'tabulator', 'publication', 'volunteer']);

it('lists every judge of the current edition with the event and the account state', function (): void {
    $scene = JudgingWorld::scene(judges: 5);
    $rehearsal = JudgingWorld::scene(editionId: EditionFactory::new()->rehearsal()->draft()->createOne()->id, handlePrefix: 'REH');
    judgeToolsLockState($scene->seat(0), 5, '2026-12-14 06:10:00');
    judgeToolsLockState($scene->seat(1), 2, null);
    judgeToolsLockState($scene->seat(2), 0, '2026-12-14 05:00:00');
    judgeToolsRemove($scene->seat(3));
    DB::table('judges')->where('id', $scene->seat(4)->judgeId)->update(['affiliation' => 'Cultural office']);
    actingAs(JudgingPageUsers::with('admin'));

    judgeToolsPage()
        ->assertOk()
        ->assertSee(['HYS-J01', 'HYS-J02', 'HYS-J03', 'HYS-J04', 'HYS-J05', 'Judge 1', 'Judge 5', 'Cultural office'])
        ->assertSee(JudgingWorld::eventName($scene))
        ->assertSee('Locked out until 14:10 (10 min left)')
        ->assertSee('Failed attempts 2 of 5')
        ->assertSee('Removed')
        ->assertSee('Active')
        ->assertDontSee('Lockout expired')
        ->assertDontSee('REH-J01')
        ->assertDontSee(JudgingWorld::eventName($rehearsal));

    expect(judgeToolsPage()->instance()->getTable()->getPollingInterval())->toBe('5s');
});

it('shows a judge once for each event the judge is assigned to', function (): void {
    $first = JudgingWorld::scene(judges: 1, eventName: 'Hip-hop showdown');
    $second = JudgingWorld::scene(judges: 0, eventName: 'Folk dance');
    $seat = $first->seat();
    JudgeAssignmentFactory::new()->forSetup($second->setupId)->forJudge($seat->judgeId)->withPin('654321')->createOne();
    actingAs(JudgingPageUsers::with('admin'));

    $component = judgeToolsPage()->assertSee('Hip-hop showdown')->assertSee('Folk dance');

    expect(substr_count($component->html(), $seat->handle))->toBeGreaterThanOrEqual(2);
});

it('says so when no judge is assigned yet', function (): void {
    JudgingWorld::scene(judges: 0);
    actingAs(JudgingPageUsers::with('admin'));

    judgeToolsPage()->assertOk()->assertSee('No judges');
});

it('never renders a pin or a pin hash', function (): void {
    $scene = JudgingWorld::scene(judges: 3);
    actingAs(JudgingPageUsers::with('admin'));

    $component = judgeToolsPage();

    foreach ([0, 1, 2] as $position) {
        $component->assertDontSee($scene->seat($position)->pin);
    }

    foreach (JudgeAssignment::query()->get() as $assignment) {
        $component->assertDontSee($assignment->pin_hash);
    }

    $component->assertDontSee('$2y$');
});

it('encodes the names it prints', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    DB::table('judges')->where('id', $scene->seat()->judgeId)->update(['name' => '<script>alert(1)</script>', 'affiliation' => '<img src=x onerror=alert(2)>']);
    actingAs(JudgingPageUsers::with('admin'));

    judgeToolsPage()
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<img src=x onerror=alert(2)>')
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;');
});

it('pages through the judges, 25 to a page', function (): void {
    JudgingWorld::scene(judges: 27);
    actingAs(JudgingPageUsers::with('admin'));

    judgeToolsPage()
        ->assertSee('HYS-J01')
        ->assertSee('HYS-J25')
        ->assertDontSee('HYS-J26')
        ->call('gotoPage', 2)
        ->assertSee('HYS-J26')
        ->assertSee('HYS-J27')
        ->assertDontSee('HYS-J01');
});

it('searches by handle, name, affiliation and event', function (): void {
    $scene = JudgingWorld::scene(judges: 3, eventName: 'Hip-hop showdown');
    DB::table('judges')->where('id', $scene->seat(2)->judgeId)->update(['affiliation' => 'Cultural office']);
    actingAs(JudgingPageUsers::with('admin'));

    judgeToolsPage()->searchTable('hys-j02')->assertSee('HYS-J02')->assertDontSee('HYS-J01')->assertDontSee('HYS-J03');
    judgeToolsPage()->searchTable('cultural')->assertSee('HYS-J03')->assertDontSee('HYS-J01');
    judgeToolsPage()->searchTable('Judge 1')->assertSee('HYS-J01')->assertDontSee('HYS-J02');
    judgeToolsPage()->searchTable('showdown')->assertSee('HYS-J01')->assertSee('HYS-J02')->assertSee('HYS-J03');
    judgeToolsPage()->searchTable('nobody')->assertDontSee('HYS-J01');
});

it('resets a pin, shows it once in a modal and keeps it out of storage', function (): void {
    $scene = JudgingWorld::scene(judges: 2, eventName: 'Hip-hop showdown');
    $seat = $scene->seat();
    $other = $scene->seat(1);
    $oldHash = JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash;
    $otherHash = JudgeAssignment::query()->findOrFail($other->assignmentId)->pin_hash;
    JudgingWorld::token($seat);
    JudgingWorld::token($other);
    $admin = JudgingPageUsers::with('admin');
    actingAs($admin);

    $component = judgeToolsPage()->callAction(TestAction::make('resetPin')->table((string) $seat->assignmentId));

    $pin = judgeToolsShownPin($seat);
    $newHash = JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash;

    expect($pin)->toMatch('/^\d{6}$/');
    $component->assertMountedActionModalSee([$pin, $seat->handle, 'Judge 1', 'Judge PIN card', 'Hip-hop showdown', 'Expires at 14 Dec 2026, 02:30 PM']);
    $component->assertNotified("PIN issued for {$seat->handle}.");

    expect(json_encode($component->get('mountedActions')))->not->toContain($pin);
    expect(Hash::check($pin, $newHash))->toBeTrue();
    expect($newHash)->not->toBe($oldHash);
    expect(JudgeAssignment::query()->findOrFail($other->assignmentId)->pin_hash)->toBe($otherHash);
    expect(PersonalAccessToken::query()->where('tokenable_id', $seat->judgeId)->count())->toBe(0);
    expect(PersonalAccessToken::query()->where('tokenable_id', $other->judgeId)->count())->toBe(1);

    $rows = AuditRows::all('judge.pin_reset');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_type'])->toBe('user');
    expect($rows[0]['actor_id'])->toBe($admin->toActorData()->id);
    expect($rows[0]['subject_id'])->toBe($seat->assignmentId);
    expect($rows[0]['edition_id'])->toBe($scene->editionId);
    expect(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['judge_id' => $seat->judgeId, 'handle' => $seat->handle, 'event_id' => $scene->eventId, 'lockout_cleared' => false]));

    $component->unmountAction();
    $component->assertDontSee($pin);

    expect($component->get('mountedActions'))->toBe([]);
    expect(json_encode(DB::table('judge_assignments')->get()))->not->toContain($pin);
    expect(AuditRows::dump())->not->toContain($pin);
    expect(json_encode(DB::table('sessions')->get()))->not->toContain($pin);
    expect(json_encode(session()->all()))->not->toContain($pin);
    judgeToolsPage()->assertDontSee($pin)->assertSee('14 Dec 2026 14:00');
});

it('warns on the pin card that a reset pin cannot sign in once the event has ended', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingWorld::freezeClock('2026-12-14 16:00:01');
    actingAs(JudgingPageUsers::with('admin'));

    $component = judgeToolsPage()->callAction(TestAction::make('resetPin')->table((string) $seat->assignmentId));

    $component->assertMountedActionModalSee([judgeToolsShownPin($seat), 'Sign-in for this event ended on 15 Dec 2026, 12:00 AM. This PIN cannot sign in.']);
});

it('resets only the pin of the assignment it was called for when the judge sits on two events', function (): void {
    $first = JudgingWorld::scene(judges: 1, eventName: 'Hip-hop showdown');
    $second = JudgingWorld::scene(judges: 0, eventName: 'Folk dance');
    $seat = $first->seat();
    $secondAssignment = JudgeAssignmentFactory::new()->forSetup($second->setupId)->forJudge($seat->judgeId)->withPin('654321')->createOne();
    $secondHash = $secondAssignment->pin_hash;
    actingAs(JudgingPageUsers::with('admin'));

    judgeToolsPage()->callAction(TestAction::make('resetPin')->table((string) $seat->assignmentId));

    expect(JudgeAssignment::query()->findOrFail($secondAssignment->id)->pin_hash)->toBe($secondHash);
    expect(Hash::check('654321', JudgeAssignment::query()->findOrFail($secondAssignment->id)->pin_hash))->toBeTrue();
});

it('unlocks the account of a locked judge and records it', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $seat = $scene->seat();
    $other = $scene->seat(1);
    judgeToolsLockState($seat, 5, '2026-12-14 06:10:00');
    judgeToolsLockState($other, 3, null);
    $admin = JudgingPageUsers::with('admin');
    actingAs($admin);

    judgeToolsPage()
        ->assertSee('Locked out until')
        ->callAction(TestAction::make('unlockAccount')->table((string) $seat->assignmentId))
        ->assertNotified('Account unlocked');

    $judge = Judge::query()->findOrFail($seat->judgeId);

    expect($judge->failed_attempts)->toBe(0);
    expect($judge->locked_until)->toBeNull();
    expect(Judge::query()->findOrFail($other->judgeId)->failed_attempts)->toBe(3);

    $rows = AuditRows::all('account.updated');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_type'])->toBe('user');
    expect($rows[0]['actor_id'])->toBe($admin->toActorData()->id);
    expect($rows[0]['subject_id'])->toBe($seat->judgeId);
    expect($rows[0]['before']['failed_attempts'] ?? null)->toBe(5);
    expect($rows[0]['after']['handle'] ?? null)->toBe($seat->handle);
    expect($rows[0]['reason'])->toBe('PIN lockout cleared');

    judgeToolsPage()->assertDontSee('Locked out until');
});

it('offers only the actions that make sense for each row', function (): void {
    $scene = JudgingWorld::scene(judges: 4);
    judgeToolsLockState($scene->seat(1), 5, '2026-12-14 06:10:00');
    judgeToolsLockState($scene->seat(2), 2, null);
    judgeToolsRemove($scene->seat(3));
    actingAs(JudgingPageUsers::with('admin'));

    $component = judgeToolsPage();
    $key = static fn (int $position): string => (string) $scene->seat($position)->assignmentId;

    $component->assertActionVisible(TestAction::make('resetPin')->table($key(0)));
    $component->assertActionHidden(TestAction::make('unlockAccount')->table($key(0)));
    $component->assertActionVisible(TestAction::make('unlockAccount')->table($key(1)));
    $component->assertActionVisible(TestAction::make('unlockAccount')->table($key(2)));
    $component->assertActionHidden(TestAction::make('resetPin')->table($key(3)));
    $component->assertActionHidden(TestAction::make('unlockAccount')->table($key(3)));
});

it('refuses a forged reset of a removed assignment', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    judgeToolsRemove($seat);
    JudgingWorld::token($seat);
    $hash = JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash;
    actingAs(JudgingPageUsers::with('admin'));

    $component = judgeToolsPage();
    judgeToolsForge($component, 'resetPin', $seat);

    expect(judgeToolsShownPin($seat))->toBe('');
    expect(JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash)->toBe($hash);
    expect(PersonalAccessToken::query()->count())->toBe(1);
    expect(AuditRows::count('judge.pin_reset'))->toBe(0);
});

it('refuses a forged unlock of an account that has nothing to clear', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    actingAs(JudgingPageUsers::with('admin'));

    $component = judgeToolsPage();
    judgeToolsForge($component, 'unlockAccount', $seat);

    expect(AuditRows::count('account.updated'))->toBe(0);
});

it('refuses forged calls for an assignment of another edition', function (): void {
    JudgingWorld::scene(judges: 1);
    $rehearsal = JudgingWorld::scene(editionId: EditionFactory::new()->rehearsal()->draft()->createOne()->id, handlePrefix: 'REH');
    $seat = $rehearsal->seat();
    judgeToolsLockState($seat, 5, '2026-12-14 06:10:00');
    JudgingWorld::token($seat);
    $hash = JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash;
    actingAs(JudgingPageUsers::with('admin'));

    $component = judgeToolsPage();
    judgeToolsForge($component, 'resetPin', $seat);
    judgeToolsForge($component, 'unlockAccount', $seat);

    expect(JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash)->toBe($hash);
    expect(Judge::query()->findOrFail($seat->judgeId)->failed_attempts)->toBe(5);
    expect(PersonalAccessToken::query()->count())->toBe(1);
    expect(AuditRows::count('judge.pin_reset'))->toBe(0);
    expect(AuditRows::count('account.updated'))->toBe(0);
});

it('stops forged calls at the panel once the user is no longer a JPG admin', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    judgeToolsLockState($seat, 5, '2026-12-14 06:10:00');
    JudgingWorld::token($seat);
    $hash = JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash;
    $admin = UserFactory::new()->admin()->createOne();
    actingAs($admin);

    $component = judgeToolsPage();
    $admin->role = Role::Organizer;

    expect(static fn () => judgeToolsForge($component, 'resetPin', $seat))->toThrow(InvalidArgumentException::class);
    expect(static fn () => judgeToolsForge($component, 'unlockAccount', $seat))->toThrow(InvalidArgumentException::class);

    expect(JudgeAssignment::query()->findOrFail($seat->assignmentId)->pin_hash)->toBe($hash);
    expect(Judge::query()->findOrFail($seat->judgeId)->failed_attempts)->toBe(5);
    expect(PersonalAccessToken::query()->count())->toBe(1);
    expect(AuditRows::count('judge.pin_reset'))->toBe(0);
    expect(AuditRows::count('account.updated'))->toBe(0);
});

it('ignores a forged call of an action that does not exist', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    actingAs(JudgingPageUsers::with('admin'));

    $component = judgeToolsPage();
    $component->call('mountAction', 'wipeEverything', [], ['table' => true, 'recordKey' => (string) $scene->seat()->assignmentId]);
    $component->call('callMountedAction');

    expect($component->get('mountedActions'))->toBe([]);
    expect(AuditRows::count('judge.pin_reset'))->toBe(0);
    expect(AuditRows::count('account.updated'))->toBe(0);
    expect(Judge::query()->count())->toBe(1);
});

it('lets the admin reopen a pin an organizer issued, for support, and records the view', function (): void {
    $scene = JudgingWorld::scene(judges: 1, eventName: 'Hip-hop showdown');
    $seat = $scene->seat();
    $issued = resolve(ResetJudgePinAction::class)->execute(JudgingPageUsers::with('organizer')->toActorData(), $seat->assignmentId);
    $admin = JudgingPageUsers::with('admin');
    actingAs($admin);

    judgeToolsPage()
        ->assertActionVisible(TestAction::make('showCredential')->table((string) $seat->assignmentId))
        ->mountAction(TestAction::make('showCredential')->table((string) $seat->assignmentId))
        ->assertMountedActionModalSee([$issued->pin, $seat->handle, 'Hip-hop showdown', 'Judge PIN card']);

    $rows = AuditRows::all('credential.viewed');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_id'])->toBe($admin->toActorData()->id);
    expect(AuditRows::dump())->not->toContain($issued->pin);
});
