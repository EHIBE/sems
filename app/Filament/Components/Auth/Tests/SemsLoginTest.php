<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Filament\Components\Auth\SemsLogin;
use App\Filament\Components\Panel\StaffPanel;
use App\Shared\Settings\Branding;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Database\Seeders\BrandingSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\seed;

function storePrivacyNotice(string $notice): void
{
    DB::table('settings')->insert([
        'key' => SettingKey::PrivacyNotice->value,
        'value' => json_encode($notice, JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function staffFor(StaffPanel $panel): User
{
    $factory = User::factory();

    return match ($panel) {
        StaffPanel::Admin => $factory->admin()->create(['email' => 'jpg@example.test']),
        StaffPanel::Organizer => $factory->organizer()->create(['email' => 'ssg@example.test']),
        StaffPanel::Tabulator => $factory->tabulator()->create(['email' => 'coa@example.test']),
        StaffPanel::Publication => $factory->publication()->create(['email' => 'tvp@example.test']),
    };
}

function failedLoginMessage(): string
{
    $message = __('filament-panels::auth/pages/login.messages.failed');

    return is_string($message) ? $message : '';
}

it('uses the SEMS login page on every panel', function (StaffPanel $panel): void {
    expect(Filament::getPanel($panel->value)->getLoginRouteAction())->toBe(SemsLogin::class);
})->with(StaffPanel::cases());

it('shows a guest the SEMS lockup, the organisation logo and the purpose of the panel', function (StaffPanel $panel): void {
    Storage::fake(Branding::DISK);
    seed(BrandingSeeder::class);

    get('/'.$panel->value.'/login')
        ->assertOk()
        ->assertSee('images/brand/sems-lockup-dark.svg', false)
        ->assertSee((string) $panel->logoUrl(), false)
        ->assertSee($panel->organisation().' logo')
        ->assertSee('Sign in to SEMS '.$panel->label())
        ->assertSee($panel->purpose())
        ->assertSee('autocomplete="current-password"', false)
        ->assertDontSee('sems-login-notice', false);
})->with(StaffPanel::cases());

it('signs in an active user of the panel', function (StaffPanel $panel): void {
    $user = staffFor($panel);
    Filament::setCurrentPanel($panel->value);

    Livewire::test(SemsLogin::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertRedirect(Filament::getPanel($panel->value)->getUrl());

    assertAuthenticatedAs($user);
})->with(StaffPanel::cases());

it('gives the panel a session cookie that ends when the browser closes', function (StaffPanel $panel): void {
    $sessionCookie = config('session.cookie');
    $cookie = get('/'.$panel->value.'/login')->assertOk()->getCookie(is_string($sessionCookie) ? $sessionCookie : '', false);

    expect($cookie?->getExpiresTime())->toBe(0);
})->with(StaffPanel::cases());

it('sets the remember cookie only when Remember me is checked', function (bool $remember): void {
    $user = staffFor(StaffPanel::Tabulator);
    Filament::setCurrentPanel(StaffPanel::Tabulator->value);

    Livewire::test(SemsLogin::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->set('data.remember', $remember)
        ->call('authenticate')
        ->assertRedirect(Filament::getPanel(StaffPanel::Tabulator->value)->getUrl());

    $guard = Auth::guard('web');

    expect($guard instanceof SessionGuard && Cookie::hasQueued($guard->getRecallerName()))->toBe($remember);
})->with(['unchecked' => false, 'checked' => true]);

it('answers a wrong password and an unknown email with the same message', function (): void {
    $user = staffFor(StaffPanel::Tabulator);
    Filament::setCurrentPanel('tabulator');

    Livewire::test(SemsLogin::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'not-the-password')
        ->call('authenticate')
        ->assertOnlyHasErrors(['data.email' => [failedLoginMessage()]]);

    Livewire::test(SemsLogin::class)
        ->set('data.email', 'nobody@example.test')
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertOnlyHasErrors(['data.email' => [failedLoginMessage()]]);

    assertGuest();
});

it('refuses an inactive account and a volunteer with the same message', function (User $user): void {
    Filament::setCurrentPanel('tabulator');

    Livewire::test(SemsLogin::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertOnlyHasErrors(['data.email' => [failedLoginMessage()]]);

    assertGuest();
})->with([
    'inactive tabulator' => fn (): User => User::factory()->tabulator()->inactive()->create(['email' => 'off@example.test']),
    'inactive organizer' => fn (): User => User::factory()->organizer()->inactive()->create(['email' => 'ssg@example.test']),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(['email' => 'vol@example.test']),
]);

it('signs in active staff of another panel and sends them on to the wrong panel page', function (User $user): void {
    Filament::setCurrentPanel('tabulator');

    Livewire::test(SemsLogin::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertRedirect(Filament::getPanel('tabulator')->getUrl());

    assertAuthenticatedAs($user);
})->with([
    'organizer' => fn (): User => User::factory()->organizer()->create(['email' => 'ssg@example.test']),
    'publication staff' => fn (): User => User::factory()->publication()->create(['email' => 'tvp@example.test']),
    'super admin' => fn (): User => User::factory()->superAdmin()->create(['email' => 'root@example.test']),
]);

it('throttles after five attempts and does not sign in on the sixth', function (): void {
    $user = staffFor(StaffPanel::Tabulator);
    Filament::setCurrentPanel('tabulator');

    $component = Livewire::test(SemsLogin::class);

    foreach (range(1, 5) as $attempt) {
        $component
            ->set('data.email', $user->email)
            ->set('data.password', 'wrong-'.$attempt)
            ->call('authenticate')
            ->assertHasErrors(['data.email']);
    }

    $component
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertNotified()
        ->assertNoRedirect();

    assertGuest();
});

it('shows the privacy notice as escaped text with its line breaks kept', function (): void {
    storePrivacyNotice("<script>alert(1)</script>\nScores only, no photos.");

    get('/organizer/login')
        ->assertOk()
        ->assertSee('Privacy notice')
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertSee('Scores only, no photos.')
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('renders the privacy notice block as exactly this escaped markup', function (): void {
    storePrivacyNotice("<b>Scores</b> & ranks only.\nNo photos.");

    $html = get('/tabulator/login')->assertOk()->getContent();

    preg_match('#<section class="sems-login-notice".*?</section>#s', is_string($html) ? $html : '', $matches);

    expect(preg_replace('/\s+/', ' ', $matches[0] ?? ''))->toBe(
        '<section class="sems-login-notice" aria-labelledby="sems-login-notice-heading"> '
        .'<h2 id="sems-login-notice-heading" class="sems-login-notice-heading">Privacy notice</h2> '
        .'<p class="sems-login-notice-text">&lt;b&gt;Scores&lt;/b&gt; &amp; ranks only. No photos.</p> '
        .'</section>',
    );
});

it('hides the privacy notice block when the notice is blank', function (): void {
    storePrivacyNotice("  \n ");

    get('/tabulator/login')
        ->assertOk()
        ->assertDontSee('sems-login-notice', false)
        ->assertDontSee('Privacy notice');
});

it('still offers sign in without the notice when the notice cannot be read', function (): void {
    $user = staffFor(StaffPanel::Tabulator);

    app()->instance(SettingsReader::class, new class implements SettingsReader
    {
        public function integer(SettingKey $key, ?int $editionId = null): int
        {
            return (int) $key->defaultValue();
        }

        public function boolean(SettingKey $key, ?int $editionId = null): bool
        {
            return (bool) $key->defaultValue();
        }

        public function string(SettingKey $key, ?int $editionId = null): string
        {
            if ($key !== SettingKey::PrivacyNotice) {
                return (string) $key->defaultValue();
            }

            throw new QueryException('sqlite', 'select * from settings', [], new RuntimeException('database is locked'));
        }
    });

    get('/tabulator/login')
        ->assertOk()
        ->assertSee(StaffPanel::Tabulator->purpose())
        ->assertDontSee('sems-login-notice', false);

    Filament::setCurrentPanel('tabulator');

    Livewire::test(SemsLogin::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertHasNoErrors();

    assertAuthenticatedAs($user);
});
