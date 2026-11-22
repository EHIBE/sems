<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use Illuminate\Support\Str;
use STS\FilamentImpersonate\ImpersonateManager;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\followingRedirects;
use function Pest\Laravel\get;

function viewAsBannerTarget(User $superAdmin, User $target): void
{
    actingAs($superAdmin);
    resolve(ImpersonateManager::class)->enter($superAdmin, $target, 'web');
}

it('shows the banner with the target, the role label and the way back on every page of the target panel', function (string $path): void {
    $superAdmin = User::factory()->superAdmin()->create(['name' => 'Ehibe']);
    viewAsBannerTarget($superAdmin, User::factory()->tabulator()->create(['name' => 'Maria Santos']));

    followingRedirects()->get($path)
        ->assertOk()
        ->assertSee('Viewing as')
        ->assertSee('Maria Santos')
        ->assertSee('(COA member)')
        ->assertSee('to Ehibe')
        ->assertSee(route('filament-impersonate.leave'));
})->with(['/tabulator', '/tabulator/volunteers']);

it('escapes the names in the banner', function (): void {
    $superAdmin = User::factory()->superAdmin()->create(['name' => '<i>Ehibe</i>']);
    viewAsBannerTarget($superAdmin, User::factory()->organizer()->create(['name' => '<script>alert(1)</script>']));

    followingRedirects()->get('/organizer')
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertSee('&lt;i&gt;Ehibe&lt;/i&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('shows no banner when nobody is impersonating', function (): void {
    actingAs(User::factory()->tabulator()->create());

    followingRedirects()->get('/tabulator')
        ->assertOk()
        ->assertDontSee('Viewing as');
});

it('keeps the banner as text with a link and no script', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    viewAsBannerTarget($superAdmin, User::factory()->publication()->create());

    $html = (string) followingRedirects()->get('/publication')->getContent();

    expect($html)->toContain('<aside class="sems-viewas"')
        ->and(Str::betweenFirst($html, '<aside class="sems-viewas"', '</aside>'))->not->toContain('<script');

    get(route('filament-impersonate.leave'));

    followingRedirects()->get('/admin')->assertDontSee('Viewing as');
});
