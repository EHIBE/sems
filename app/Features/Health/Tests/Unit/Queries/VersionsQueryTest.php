<?php

declare(strict_types=1);

use App\Features\Health\DTOs\RuntimeVersionsData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Models\Queries\VersionsQuery;

it('shows the PHP version as the value and the rest as detail', function (): void {
    $card = new VersionsQuery(new RuntimeVersionsData('8.5.1', '13.35.0', 'v0.11.0'))->card();

    expect($card->name)->toBe('Versions')
        ->and($card->value)->toBe('PHP 8.5.1')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toBe('Laravel 13.35.0. Application v0.11.0.');
});
