<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\CreateVolunteerAction;
use App\Features\Accounts\DTOs\NewVolunteerData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Components\Concerns\PanelActor;
use App\Shared\Authorization\Role;
use App\Shared\Http\RateLimiters;
use Filament\Facades\Filament;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use STS\FilamentImpersonate\ImpersonateManager;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\followingRedirects;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

function viewAsManager(): ImpersonateManager
{
    return resolve(ImpersonateManager::class);
}

it('lets the super admin view as an active tabulator and lands on the tabulator panel home', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    $sessionId = session()->getId();

    Livewire::test(ListUsers::class)
        ->assertTableActionVisible('viewAs', $tabulator)
        ->assertTableActionEnabled('viewAs', $tabulator)
        ->assertTableActionHasIcon('viewAs', 'impersonate-icon', $tabulator)
        ->callTableAction('viewAs', $tabulator)
        ->assertRedirect(url('/tabulator'));

    expect(auth()->id())->toBe($tabulator->id)
        ->and(viewAsManager()->getImpersonatorId())->toBe($superAdmin->id)
        ->and(session()->getId())->not->toBe($sessionId)
        ->and(Support::audit('account.impersonation_started')[0]['subject_id'] ?? null)->toBe($tabulator->id);
});

it('hides view as from every role but the super admin', function (Role $role): void {
    $tabulator = User::factory()->tabulator()->create();
    actingAs(Support::userWithRole($role));

    Livewire::test(ListUsers::class)->assertTableActionHidden('viewAs', $tabulator);
})->with(['admin' => [Role::Admin]]);

it('ignores a forged view as call from an admin', function (): void {
    $admin = User::factory()->admin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($admin);

    $page = Livewire::test(ListUsers::class);
    $page->call('mountAction', 'viewAs', [], ['table' => true, 'recordKey' => (string) $tabulator->id]);
    $page->call('callMountedAction');

    expect(auth()->id())->toBe($admin->id)
        ->and(viewAsManager()->isImpersonating())->toBeFalse()
        ->and(Support::audit('account.impersonation_started'))->toBe([]);
});

it('ignores a forged view as call on a refused account', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $other = User::factory()->superAdmin()->create();
    actingAs($superAdmin);

    $page = Livewire::test(ListUsers::class);
    $page->call('mountAction', 'viewAs', [], ['table' => true, 'recordKey' => (string) $other->id]);
    $page->call('callMountedAction');

    expect(auth()->id())->toBe($superAdmin->id)
        ->and(viewAsManager()->isImpersonating())->toBeFalse();
});

it('disables view as on a refused account and tells why', /** @param Closure(User): User $target */ function (Closure $target, string $reason): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $record = $target($superAdmin);
    actingAs($superAdmin);

    Livewire::test(ListUsers::class)
        ->assertTableActionDisabled('viewAs', $record)
        ->assertSee($reason)
        ->callTableAction('viewAs', $record);

    expect(viewAsManager()->isImpersonating())->toBeFalse();
})->with([
    'own account' => [fn (User $superAdmin): User => $superAdmin, 'This is your own account.'],
    'another super admin' => [fn (): User => User::factory()->superAdmin()->create(), 'A super administrator account cannot be viewed as.'],
    'inactive' => [fn (): User => User::factory()->tabulator()->inactive()->create(), 'This account is not active.'],
    'must change password' => [fn (): User => User::factory()->tabulator()->mustChangePassword()->create(), 'This account must change its password before it can be viewed as.'],
]);

it('acts as the target and stamps the super admin on what the target does', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    Livewire::test(ListUsers::class)->callTableAction('viewAs', $tabulator);
    Filament::setCurrentPanel('tabulator');

    app(CreateVolunteerAction::class)->execute(PanelActor::current(), new NewVolunteerData('Vic Reyes', 'vic'));

    expect(Support::audit('account.created')[0]['actor_id'] ?? null)->toBe($tabulator->id)
        ->and(Support::audit('account.created')[0]['impersonator_id'] ?? null)->toBe($superAdmin->id);
});

it('gives the impersonated session the target rights only', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $admin = User::factory()->admin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    Livewire::test(ListUsers::class)->callTableAction('viewAs', $admin);

    expect(PanelActor::current()->hasRole(Role::SuperAdmin))->toBeFalse()
        ->and(PanelActor::current()->impersonatorId)->toBe($superAdmin->id);

    $page = Livewire::test(ListUsers::class)->assertTableActionHidden('viewAs', $tabulator);
    $page->call('mountAction', 'viewAs', [], ['table' => true, 'recordKey' => (string) $tabulator->id]);
    $page->call('callMountedAction');

    expect(auth()->id())->toBe($admin->id)
        ->and(Support::audit('account.impersonation_started'))->toHaveCount(1);

    get('/admin/branding')->assertForbidden();
});

it('returns the super admin to the staff users list with full rights', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    Livewire::test(ListUsers::class)->callTableAction('viewAs', $tabulator);

    get(route('filament-impersonate.leave'))->assertRedirect(UserResource::getUrl('index'));

    expect(auth()->id())->toBe($superAdmin->id)
        ->and(viewAsManager()->isImpersonating())->toBeFalse()
        ->and(Support::audit('account.impersonation_ended')[0]['actor_id'] ?? null)->toBe($superAdmin->id);

    get(UserResource::getUrl('index'))->assertOk();
});

it('stops a super admin after ten starts in a minute', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);

    for ($attempt = 0; $attempt < RateLimiters::IMPERSONATION_PER_MINUTE; $attempt++) {
        RateLimiter::hit(RateLimiters::IMPERSONATION.':'.$superAdmin->id);
    }

    Livewire::test(ListUsers::class)
        ->callTableAction('viewAs', $tabulator)
        ->assertNotified('Too many view as starts');

    expect(viewAsManager()->isImpersonating())->toBeFalse();
});

it('names the account in the confirmation with its html escaped', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create(['name' => '<b>Maria</b>']);
    actingAs($superAdmin);

    $page = Livewire::test(ListUsers::class)->mountTableAction('viewAs', $tabulator);

    $page->assertMountedActionModalSee('View SEMS as <b>Maria</b>?');
    $page->assertMountedActionModalDontSeeHtml('<b>Maria</b>');
});

it('ends the impersonation and signs the super admin out when the target signs out', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    Livewire::test(ListUsers::class)->callTableAction('viewAs', $tabulator);

    post(route('filament.tabulator.auth.logout'))->assertRedirect();

    expect(auth()->guest())->toBeTrue()
        ->and(viewAsManager()->isImpersonating())->toBeFalse()
        ->and(Support::audit('account.impersonation_ended')[0]['actor_id'] ?? null)->toBe($superAdmin->id)
        ->and(Support::audit('account.impersonation_ended')[0]['subject_id'] ?? null)->toBe($tabulator->id);

    get('/admin')->assertRedirect(url('/admin/login'));
});

it('keeps the impersonated session through the password hash check and drops it once the target password changes', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    viewAsManager()->enter($superAdmin, $tabulator, 'web');

    followingRedirects()->get('/tabulator')->assertOk();
    followingRedirects()->get('/tabulator')->assertOk();

    expect(auth()->id())->toBe($tabulator->id)
        ->and(session('password_hash_web'))->toBe(sessionPasswordHash($tabulator));

    $tabulator->forceFill(['password' => 'a-new-password-for-coa'])->save();
    auth()->forgetGuards();

    get('/tabulator')->assertRedirect(url('/tabulator/login'));

    expect(auth()->guest())->toBeTrue()
        ->and(viewAsManager()->isImpersonating())->toBeFalse()
        ->and(Support::audit('account.impersonation_ended')[0]['impersonator_id'] ?? null)->toBe($superAdmin->id);
});

it('stores the super admin password hash again after the return so no stale hash is kept', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    viewAsManager()->enter($superAdmin, $tabulator, 'web');
    followingRedirects()->get('/tabulator')->assertOk();

    get(route('filament-impersonate.leave'));
    followingRedirects()->get('/admin')->assertOk();

    expect(auth()->id())->toBe($superAdmin->id)
        ->and(session('password_hash_web'))->toBe(sessionPasswordHash($superAdmin));
});

function sessionPasswordHash(User $user): string
{
    $guard = auth()->guard('web');

    return $guard instanceof SessionGuard ? $guard->hashPasswordForCookie($user->password) : '';
}
