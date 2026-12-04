<?php

declare(strict_types=1);

use App\Features\Accounts\Tests\Support\FrozenClock;
use App\Features\Settings\Models\Setting;
use App\Features\Settings\Tests\Support\Users;
use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingKey;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\withHeaders;

function idleClockAt(int $minutes): void
{
    app()->instance(Clock::class, new FrozenClock(CarbonImmutable::parse('2026-12-05 08:00:00', 'UTC')->addMinutes($minutes)));
}

it('ends an idle panel session after 120 minutes', function (): void {
    expect(config('session.lifetime'))->toBe(120)
        ->and(SettingKey::AccountsIdleTimeoutMinutes->defaultValue())->toBe(120);
});

it('keeps a panel session that is used within the idle limit', function (): void {
    actingAs(Users::with(Role::Organizer));
    idleClockAt(0);
    get('/organizer/privacy-notice')->assertOk();

    idleClockAt(100);
    get('/organizer/privacy-notice')->assertOk();

    idleClockAt(200);
    get('/organizer/privacy-notice')->assertOk();

    assertAuthenticated();
});

it('signs out a panel session idle longer than the limit and sends it to the login', function (): void {
    actingAs(Users::with(Role::Organizer));
    idleClockAt(0);
    get('/organizer/privacy-notice')->assertOk();

    idleClockAt(121);
    get('/organizer/privacy-notice')->assertRedirect('/organizer/login');

    assertGuest();
});

it('reads the idle limit from the setting', function (): void {
    Setting::query()->create(['key' => SettingKey::AccountsIdleTimeoutMinutes->value, 'value' => 30]);
    actingAs(Users::with(Role::Organizer));
    idleClockAt(0);
    get('/organizer/privacy-notice')->assertOk();

    idleClockAt(31);
    get('/organizer/privacy-notice')->assertRedirect('/organizer/login');

    assertGuest();
});

it('does not count background polling as activity', function (): void {
    actingAs(Users::with(Role::Organizer));
    idleClockAt(0);
    get('/organizer/privacy-notice')->assertOk();

    idleClockAt(100);
    $livewire = withHeaders(['X-Livewire' => '1']);
    $livewire->get('/organizer/privacy-notice?'.http_build_query(['components' => [['updates' => [], 'calls' => [['method' => '$refresh']]]]]));
    $livewire->flushHeaders();

    idleClockAt(121);
    get('/organizer/privacy-notice')->assertRedirect('/organizer/login');

    assertGuest();
});

it('counts a livewire action by the user as activity', function (): void {
    actingAs(Users::with(Role::Organizer));
    idleClockAt(0);
    get('/organizer/privacy-notice')->assertOk();

    idleClockAt(100);
    $livewire = withHeaders(['X-Livewire' => '1']);
    $livewire->get('/organizer/privacy-notice?'.http_build_query(['components' => [['updates' => [], 'calls' => [['method' => 'save']]]]]));
    $livewire->flushHeaders();

    idleClockAt(121);
    get('/organizer/privacy-notice')->assertOk();

    assertAuthenticated();
});
