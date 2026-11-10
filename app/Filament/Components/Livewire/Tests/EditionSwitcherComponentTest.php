<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\FixedCurrentEdition;
use App\Features\Editions\Tests\Support\Users;
use App\Filament\Admin\Livewire\EditionSwitcher as AdminEditionSwitcher;
use App\Filament\Organizer\Livewire\EditionSwitcher as OrganizerEditionSwitcher;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

dataset('edition switchers', [
    'organizer panel' => [OrganizerEditionSwitcher::class, 'organizer', Role::Organizer],
    'admin panel' => [AdminEditionSwitcher::class, 'admin', Role::Admin],
]);

it('lists every edition by name once a rehearsal edition exists', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->real()->active()->createOne(['name' => 'Intramurals 2026']);
    Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);
    actingAs(Users::with($role));

    Livewire::test($component)
        ->assertSee('Active edition: Intramurals 2026')
        ->assertSeeHtml('>Intramurals 2026</option>')
        ->assertSeeHtml('>Training run</option>')
        ->assertDontSee('(rehearsal, draft)')
        ->assertSeeHtml('<select');
})->with('edition switchers');

it('adds the type and status only to editions that share a name', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->real()->active()->createOne(['name' => 'Intramurals 2026']);
    Edition::factory()->rehearsal()->createOne(['name' => 'Intramurals 2026']);
    Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);
    actingAs(Users::with($role));

    Livewire::test($component)
        ->assertSee('Intramurals 2026 (real, active)')
        ->assertSee('Intramurals 2026 (rehearsal, draft)')
        ->assertSeeHtml('>Training run</option>');
})->with('edition switchers');

it('says there is no active edition when none runs', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);
    actingAs(Users::with($role));

    Livewire::test($component)->assertSee('No active edition');
})->with('edition switchers');

it('renders nothing but its wrapper while no rehearsal edition exists', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->real()->active()->createOne(['name' => 'Intramurals 2026']);
    actingAs(Users::with($role));

    Livewire::test($component)
        ->assertDontSeeHtml('<select')
        ->assertDontSee('Intramurals 2026');
})->with('edition switchers');

it('renders nothing but its wrapper while the rehearsal visibility flag is off', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);
    DB::table('settings')->insert([
        'key' => 'flags.rehearsal_visible',
        'value' => json_encode(false),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    actingAs(Users::with($role));

    Livewire::test($component)
        ->assertDontSeeHtml('<select')
        ->assertDontSee('Training run');
})->with('edition switchers');

it('renders nothing for roles that may not switch editions', function (string $component, string $panel, Role $role, Role $outsider): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);
    actingAs(Users::with($outsider));

    Livewire::test($component)
        ->assertDontSeeHtml('<select')
        ->assertDontSee('Training run');
})->with('edition switchers')->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('renders nothing for a guest', function (string $component, string $panel): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->rehearsal()->createOne(['name' => 'Training run']);

    Livewire::test($component)->assertDontSeeHtml('<select');
})->with([
    'organizer panel' => [OrganizerEditionSwitcher::class, 'organizer'],
    'admin panel' => [AdminEditionSwitcher::class, 'admin'],
]);

it('stores the chosen edition in the session and tells the browser to reload', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    actingAs(Users::with($role));

    Livewire::test($component)
        ->set('selected', (string) $rehearsal->id)
        ->assertDispatched('edition-switched');

    expect(app(Session::class)->get('sems.edition_id'))->toBe($rehearsal->id);
})->with('edition switchers');

it('clears the choice when the default option is picked', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    actingAs(Users::with($role));
    $switcher = Livewire::test($component)->set('selected', (string) $rehearsal->id);

    $switcher->set('selected', '')->assertDispatched('edition-switched');

    expect(app(Session::class)->has('sems.edition_id'))->toBeFalse();
})->with('edition switchers');

it('refuses an edition that does not exist, keeps the earlier choice and resets the list', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->real()->active()->createOne();
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    actingAs(Users::with($role));
    $switcher = Livewire::test($component)->set('selected', (string) $rehearsal->id);

    $switcher->set('selected', '999')
        ->assertNotified('Not found')
        ->assertSet('selected', '');

    expect(app(Session::class)->get('sems.edition_id'))->toBe($rehearsal->id);
})->with('edition switchers');

it('ignores a choice that is not an edition id', function (string $component, string $panel, Role $role, string $forged): void {
    Filament::setCurrentPanel($panel);
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    actingAs(Users::with($role));
    $switcher = Livewire::test($component)->set('selected', (string) $rehearsal->id);

    $switcher->set('selected', $forged)->assertNotDispatched('edition-switched');

    expect(app(Session::class)->get('sems.edition_id'))->toBe($rehearsal->id);
})->with('edition switchers')->with([
    'text' => 'abc',
    'negative number' => '-1',
    'decimal' => '1.5',
    'markup' => '<b>1</b>',
]);

it('refuses a forged choice from a role outside the policy and audits the denial', function (string $component, string $panel, Role $role, Role $outsider): void {
    Filament::setCurrentPanel($panel);
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    $user = Users::with($outsider);
    actingAs($user);

    Livewire::test($component)
        ->set('selected', (string) $rehearsal->id)
        ->assertNotified('Forbidden')
        ->assertNotDispatched('edition-switched');

    expect(app(Session::class)->has('sems.edition_id'))->toBeFalse();

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['actor_id'])->toBe($user->getAuthIdentifier())
        ->and($audit[0]['reason'])->toBe('editions.manage: select');
})->with('edition switchers')->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('starts on the default option when no edition was chosen', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->real()->active()->createOne();
    Edition::factory()->rehearsal()->createOne();
    actingAs(Users::with($role));

    Livewire::test($component)->assertSet('selected', '');
})->with('edition switchers');

it('starts on the edition the current edition query resolved when it is not the active real one', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    $real = Edition::factory()->real()->active()->createOne();
    $rehearsal = Edition::factory()->rehearsal()->createOne();
    app()->instance(CurrentEdition::class, new FixedCurrentEdition($rehearsal->toData(), $real->toData(), [$real->toData(), $rehearsal->toData()]));
    actingAs(Users::with($role));

    Livewire::test($component)->assertSet('selected', (string) $rehearsal->id);
})->with('edition switchers');

it('encodes edition names that contain markup', function (string $component, string $panel, Role $role): void {
    Filament::setCurrentPanel($panel);
    Edition::factory()->rehearsal()->createOne(['name' => '<script>alert(1)</script>']);
    actingAs(Users::with($role));

    Livewire::test($component)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
})->with('edition switchers');
