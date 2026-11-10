<?php

declare(strict_types=1);

use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Filament\Admin\Pages\ChangePassword as AdminChangePassword;
use App\Filament\Components\Auth\RequirePasswordChange;
use App\Filament\Organizer\Pages\ChangePassword as OrganizerChangePassword;
use App\Filament\Publication\Pages\ChangePassword as PublicationChangePassword;
use App\Filament\Tabulator\Pages\ChangePassword as TabulatorChangePassword;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

afterEach(function (): void {
    Password::defaults(static fn (): ?Password => null);
});

it('opens the change password page of the panel for its own role only', function (Role $role, string $panelId, int $status): void {
    Filament::setCurrentPanel($panelId);
    actingAs(Support::userWithRole($role));

    get('/'.$panelId.'/change-password')->assertStatus($status);
})->with([
    'admin on admin' => [Role::Admin, 'admin', 200],
    'organizer on organizer' => [Role::Organizer, 'organizer', 200],
    'tabulator on tabulator' => [Role::Tabulator, 'tabulator', 200],
    'publication staff on publication' => [Role::Publication, 'publication', 200],
    'organizer on tabulator' => [Role::Organizer, 'tabulator', 403],
    'volunteer on admin' => [Role::Volunteer, 'admin', 403],
]);

it('changes the own password through the action, clears the flag and keeps the session valid', function (string $panelId, Role $role, string $page): void {
    Filament::setCurrentPanel($panelId);
    $user = Support::userWithRole($role);
    $user->forceFill(['must_change_password' => true])->save();
    actingAs($user);

    Livewire::test($page)
        ->fillForm(['current_password' => 'password', 'password' => Support::STRONG_PASSWORD, 'password_confirmation' => Support::STRONG_PASSWORD])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $user->refresh();

    expect($user->must_change_password)->toBeFalse()
        ->and(Support::passwordMatches($user, Support::STRONG_PASSWORD))->toBeTrue()
        ->and(session('password_hash_web'))->toBe($user->password)
        ->and(Support::audit('account.updated'))->toHaveCount(1)
        ->and(Support::audit('account.updated')[0]['actor_id'])->toBe($user->id);
})->with([
    'admin' => ['admin', Role::Admin, AdminChangePassword::class],
    'organizer' => ['organizer', Role::Organizer, OrganizerChangePassword::class],
    'tabulator' => ['tabulator', Role::Tabulator, TabulatorChangePassword::class],
    'publication' => ['publication', Role::Publication, PublicationChangePassword::class],
]);

it('shows errors on the right fields and changes nothing', function (array $input, string $field): void {
    Filament::setCurrentPanel('tabulator');
    $user = Support::userWithRole(Role::Tabulator);
    actingAs($user);

    Livewire::test(TabulatorChangePassword::class)
        ->fillForm($input)
        ->call('save')
        ->assertHasFormErrors([$field]);

    expect(Support::passwordMatches($user, 'password'))->toBeTrue()
        ->and(Support::audit('account.updated'))->toBe([]);
})->with([
    'wrong current password' => [['current_password' => 'nope', 'password' => 'Brand-new#Passw0rd', 'password_confirmation' => 'Brand-new#Passw0rd'], 'current_password'],
    'confirmation differs' => [['current_password' => 'password', 'password' => 'Brand-new#Passw0rd', 'password_confirmation' => 'Other-new#Passw0rd'], 'password'],
    'same as current' => [['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'], 'password'],
    'empty' => [['current_password' => '', 'password' => '', 'password_confirmation' => ''], 'current_password'],
]);

it('applies the configured password rule to the new password', function (): void {
    Password::defaults(static fn (): Password => Password::min(12)->mixedCase()->letters()->numbers()->symbols());
    Filament::setCurrentPanel('publication');
    $user = Support::userWithRole(Role::Publication);
    actingAs($user);

    Livewire::test(PublicationChangePassword::class)
        ->fillForm(['current_password' => 'password', 'password' => 'weakpass', 'password_confirmation' => 'weakpass'])
        ->call('save')
        ->assertHasFormErrors(['password']);

    expect(Support::passwordMatches($user, 'password'))->toBeTrue();
});

it('sends a staff user who must change the password to the change password page', function (): void {
    Route::middleware(['web', 'auth', RequirePasswordChange::class])->get('/probe/coa-area', fn (): string => 'ok');
    Filament::setCurrentPanel('tabulator');
    $tabulator = Support::userWithRole(Role::Tabulator);
    $tabulator->forceFill(['must_change_password' => true])->save();
    actingAs($tabulator);

    get('/probe/coa-area')->assertRedirect(route('filament.tabulator.pages.change-password'));
    get('/tabulator/change-password')->assertOk();
});

it('lets a staff user who already changed the password through', function (): void {
    Route::middleware(['web', 'auth', RequirePasswordChange::class])->get('/probe/coa-area', fn (): string => 'ok');
    Filament::setCurrentPanel('tabulator');
    actingAs(Support::userWithRole(Role::Tabulator));

    get('/probe/coa-area')->assertOk();
});

it('lets the sign out and the page requests of the form pass while the password is pending', function (): void {
    Route::middleware(['web', 'auth', RequirePasswordChange::class])->post('/probe/coa-area', fn (): string => 'ok');
    Filament::setCurrentPanel('tabulator');
    $tabulator = Support::userWithRole(Role::Tabulator);
    $tabulator->forceFill(['must_change_password' => true])->save();
    actingAs($tabulator);

    post('/probe/coa-area')->assertOk();
});
