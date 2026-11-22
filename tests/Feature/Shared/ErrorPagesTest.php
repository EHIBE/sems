<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\withSession;

it('shows a guest a styled not found page that leads to the public page', function (): void {
    $response = get('/no-such-page');

    $response->assertNotFound()
        ->assertSee('We could not find that page')
        ->assertSee('Go to the SEMS home page')
        ->assertSee('href="'.url('/').'"', false)
        ->assertSee('Error 404. Reference '.$response->headers->get('X-Request-Id'))
        ->assertSee('sems-lockup-dark.svg');
});

it('leads a signed in staff user from a not found page to their own panel', function (): void {
    $organizer = User::factory()->organizer()->create();

    withSession([auth()->guard('web')->getName() => $organizer->id])
        ->get('/organizer/no-such-page')
        ->assertNotFound()
        ->assertSee('Go to the SSG panel')
        ->assertSee('href="'.url('/organizer').'"', false);
});

it('shows a styled forbidden page inside the panel of the user', function (): void {
    actingAs(User::factory()->admin()->create());

    get('/admin/branding')
        ->assertForbidden()
        ->assertSee('This page is not open to your account')
        ->assertSee('Go to the JPG panel');
});

it('renders the page expired page with a way home', function (): void {
    $html = view('errors.419')->render();

    expect($html)->toContain('This page expired')
        ->and($html)->toContain('Go to the SEMS home page')
        ->and($html)->toContain('Error 419');
});

it('shows a styled server error page with no detail of the failure', function (): void {
    config(['app.debug' => false]);
    Route::get('/sems-test-failure', static fn () => throw new RuntimeException('secret table users_backup'));

    get('/sems-test-failure')
        ->assertInternalServerError()
        ->assertSee('Something went wrong on our side')
        ->assertDontSee('secret table users_backup')
        ->assertDontSee('RuntimeException')
        ->assertDontSee(base_path());
});

it('keeps the api and staff responses as they were', function (): void {
    getJson('/api/v1/no-such-endpoint')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json');

    get('/api/v1/no-such-endpoint')->assertDontSee('We could not find that page');

    get('/staff/attachments/1')
        ->assertUnauthorized()
        ->assertContent('Unauthenticated.');
});

it('still sends a guest on a panel to its login page', function (): void {
    get('/tabulator')->assertRedirect(url('/tabulator/login'));
});

it('answers an unknown page inside the web session so the page knows who is signed in', function (): void {
    $cookie = config()->string('session.cookie');

    get('/organizer/no-such-page')->assertNotFound()->assertCookie($cookie);
    getJson('/api/v1/no-such-endpoint')->assertNotFound()->assertCookieMissing($cookie);
});

it('keeps the retired panel paths answering not found', function (string $path): void {
    get($path)->assertNotFound();
})->with(['/jpg', '/ssg', '/coa', '/tvp']);
