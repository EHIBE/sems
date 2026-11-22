<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Filament\Components\Panel\StaffPanel;
use App\Shared\Authorization\Role;
use App\Shared\Settings\BrandingLabel;
use Illuminate\Support\Facades\DB;
use STS\FilamentImpersonate\ImpersonateManager;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

$wrongPanelCases = [];

foreach ([Role::SuperAdmin, Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication] as $role) {
    foreach (['admin', 'organizer', 'tabulator', 'publication'] as $panelId) {
        if ($role->panelId() !== $panelId) {
            $wrongPanelCases[$role->value.' on '.$panelId] = [$role, $panelId];
        }
    }
}

it('tells a staff user which panel this is and leads them to their own', function (Role $role, string $panelId): void {
    $refused = StaffPanel::from($panelId);
    $own = StaffPanel::from($role->panelId() ?? '');
    actingAs(Support::userWithRole($role));

    get('/'.$panelId)
        ->assertForbidden()
        ->assertSee('This is the '.$refused->label().' panel')
        ->assertSee('You are signed in as '.BrandingLabel::role($role))
        ->assertSee('Go to the '.$own->label().' panel')
        ->assertSee('href="'.$own->homeUrl().'"', false)
        ->assertSee('action="'.route('filament.'.$own->value.'.auth.logout').'"', false)
        ->assertSee('Sign out')
        ->assertSeeInOrder([$refused->label().' panel', 'Your panel'])
        ->assertDontSee('This page is not open to your account');

    expect(auth()->check())->toBeTrue();
})->with($wrongPanelCases);

it('signs out an inactive account and says why', function (): void {
    actingAs(User::factory()->tabulator()->inactive()->create());

    get('/tabulator')
        ->assertForbidden()
        ->assertSee('This account is not active')
        ->assertSee('Go to the SEMS home page')
        ->assertDontSee('Your panel')
        ->assertDontSee('Sign out');

    expect(auth()->guest())->toBeTrue();
});

it('signs out a volunteer and sends them to the volunteer app', function (): void {
    actingAs(User::factory()->volunteer()->create());

    get('/organizer')
        ->assertForbidden()
        ->assertSee('Volunteers use the volunteer app')
        ->assertSee('href="'.route('pwa.volunteer').'"', false);

    expect(auth()->guest())->toBeTrue();
});

it('reveals nothing of the refused panel', function (): void {
    actingAs(User::factory()->organizer()->create());

    get('/tabulator')
        ->assertForbidden()
        ->assertDontSee('Review queue')
        ->assertDontSee('fi-sidebar');
});

it('keeps json and livewire refusals as plain 403 answers', function (): void {
    actingAs(User::factory()->organizer()->create());

    getJson('/tabulator')->assertForbidden()->assertDontSee('This is the COA panel');
    get('/tabulator', ['X-Livewire' => 'true'])->assertForbidden()->assertDontSee('This is the COA panel');
});

it('shows the banner on the wrong panel page with every name escaped', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $organizer = User::factory()->organizer()->create(['name' => '<script>alert(1)</script>']);
    actingAs($superAdmin);
    resolve(ImpersonateManager::class)->enter($superAdmin, $organizer, 'web');

    get('/tabulator')
        ->assertForbidden()
        ->assertSee('This is the COA panel')
        ->assertSee('Viewing as')
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('ends the impersonation with a record when the target is deactivated mid session', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    resolve(ImpersonateManager::class)->enter($superAdmin, $tabulator, 'web');
    $tabulator->forceFill(['active' => false])->save();

    get('/tabulator')->assertForbidden()->assertSee('This account is not active');

    expect(auth()->guest())->toBeTrue()
        ->and(resolve(ImpersonateManager::class)->isImpersonating())->toBeFalse()
        ->and(DB::table('audit_log')->where('action', 'account.impersonation_ended')->value('subject_id'))->toBe($tabulator->id);
});
