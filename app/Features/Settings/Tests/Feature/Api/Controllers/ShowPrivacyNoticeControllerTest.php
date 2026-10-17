<?php

declare(strict_types=1);

use App\Features\Settings\Models\Setting;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withToken;

it('returns an empty notice until one is written', function (): void {
    getJson('/api/v1/privacy-notice')
        ->assertOk()
        ->assertExactJson(['notice' => '']);
});

it('returns the stored notice and nothing else', function (): void {
    Setting::query()->create(['key' => 'privacy.notice', 'value' => 'We keep scores only.']);
    Setting::query()->create(['key' => 'maintenance.banner_text', 'value' => 'Back at 5 pm']);

    getJson('/api/v1/privacy-notice')
        ->assertOk()
        ->assertExactJson(['notice' => 'We keep scores only.']);
});

it('is served at a stable named route', function (): void {
    expect(route('privacy-notice.show', absolute: false))->toBe('/api/v1/privacy-notice');
});

it('answers guests and ignores a bearer token that means nothing', function (): void {
    Setting::query()->create(['key' => 'privacy.notice', 'value' => 'We keep scores only.']);

    withToken('not-a-real-token')->getJson('/api/v1/privacy-notice')
        ->assertOk()
        ->assertJsonPath('notice', 'We keep scores only.');
});

it('returns markup as plain json text that no browser will run', function (): void {
    Setting::query()->create(['key' => 'privacy.notice', 'value' => '<script>alert(1)</script>']);

    getJson('/api/v1/privacy-notice')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('notice', '<script>alert(1)</script>');
});

it('limits reads and answers with a rate-limited problem document', function (): void {
    config(['sems.rate_limits.read_per_minute' => 2]);

    getJson('/api/v1/privacy-notice')->assertOk();
    getJson('/api/v1/privacy-notice')->assertOk();

    getJson('/api/v1/privacy-notice')
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/rate-limited')
        ->assertHeader('Retry-After');
});
