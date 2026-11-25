<?php

declare(strict_types=1);

use Tests\Stress\Stress;
use Tests\TestCase;

use function Pest\Stressless\stress;

uses(TestCase::class);

it('serves a public page that has no rate limit to many viewers at once without a failure', function (string $path): void {
    $result = Stress::measured(stress(Stress::HOST.$path)->concurrently(Stress::PUBLIC_VIEWERS)->for(Stress::SECONDS)->seconds()->run());

    expect($result->requests()->count())->toBeGreaterThan(0);
    expect($result->requests()->failed()->count())->toBe(0);
})->with(['/', '/schedule', '/board/standings.json']);

it('serves a rate limited public read to one client within its limit without a failure', function (string $path): void {
    $result = Stress::measured(stress(Stress::HOST.$path)->for(Stress::LIMITED_SECONDS)->seconds()->run());

    expect($result->requests()->count())->toBeGreaterThan(0);
    expect($result->requests()->failed()->count())->toBe(0);
})->with(['/api/v1/public/standings', '/api/v1/branding', '/api/v1/privacy-notice']);
