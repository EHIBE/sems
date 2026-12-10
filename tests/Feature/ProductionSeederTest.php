<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Team;
use App\Features\Directory\Models\Venue;
use App\Features\Editions\Models\Edition;
use App\Features\Events\Models\Event;
use App\Features\Settings\Models\Setting;
use App\Shared\Authorization\Role;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\seed;

beforeEach(function (): void {
    Storage::fake('public');
    config(['app.env' => 'production', 'sems.local_accounts.superadmin_password' => 'a-production-root-password']);
});

it('seeds only the super administrator, the branding, the teams, the categories and the venues', function (): void {
    seed(ProductionSeeder::class);

    $superAdmin = User::query()->sole();

    expect($superAdmin->email)->toBe('ehibe@ehibe.com')
        ->and($superAdmin->role)->toBe(Role::SuperAdmin)
        ->and($superAdmin->active)->toBeTrue()
        ->and($superAdmin->must_change_password)->toBeFalse()
        ->and(Hash::check('a-production-root-password', $superAdmin->password))->toBeTrue()
        ->and(Team::query()->count())->toBe(5)
        ->and(Category::query()->count())->toBe(4)
        ->and(Venue::query()->count())->toBe(15)
        ->and(Setting::query()->where('key', 'branding.panel.organizer.name')->value('value'))->toBe('Supreme Student Government')
        ->and(Edition::query()->count())->toBe(0)
        ->and(Event::query()->count())->toBe(0);
});

it('gives the same result when it runs twice and never changes an existing password', function (): void {
    seed(ProductionSeeder::class);
    $password = User::query()->sole()->password;
    $settings = Setting::query()->count();

    config(['sems.local_accounts.superadmin_password' => 'another-root-password']);
    seed(ProductionSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(User::query()->sole()->password)->toBe($password)
        ->and(Setting::query()->count())->toBe($settings)
        ->and(Team::query()->count())->toBe(5)
        ->and(Venue::query()->count())->toBe(15);
});

it('keeps the teams and categories an organizer edited when it runs again', function (): void {
    seed(ProductionSeeder::class);
    Team::query()->firstOrFail()->update(['squad_name' => 'Renamed Squad']);
    Category::query()->firstOrFail()->update(['name' => 'Renamed Category']);

    seed(ProductionSeeder::class);

    expect(Team::query()->where('squad_name', 'Renamed Squad')->count())->toBe(1)
        ->and(Category::query()->where('name', 'Renamed Category')->count())->toBe(1)
        ->and(Team::query()->count())->toBe(5)
        ->and(Category::query()->count())->toBe(4);
});

it('refuses and writes nothing when no super administrator password is configured', function (): void {
    config(['sems.local_accounts.superadmin_password' => '']);
    $settings = Setting::query()->count();

    expect(fn () => seed(ProductionSeeder::class))->toThrow(RuntimeException::class, 'Set SEMS_SUPERADMIN_PASSWORD');

    expect(User::query()->count())->toBe(0)
        ->and(Team::query()->count())->toBe(0)
        ->and(Setting::query()->count())->toBe($settings);
});
