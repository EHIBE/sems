<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Tests\Stress\Stress;
use Tests\TestCase;

use function Pest\Stressless\stress;

uses(TestCase::class);

it('stores one result version when a volunteer storms one submission with one idempotency key', function (): void {
    $headers = Stress::signInVolunteer();

    try {
        $scope = Stress::openResultScope($headers);

        expect($scope)->not->toBeNull('The stress volunteer has no unsubmitted result scope left. Run composer reset and seed the demo again.');

        $payload = [
            'client_uuid' => (string) Str::uuid(),
            'round_id' => $scope['round'] ?? null,
            'entries' => array_map(fn (int $entryId, int $index): array => ['event_entry_id' => $entryId, 'status' => 'competing', 'rank' => $index + 1], $scope['entries'] ?? [], array_keys($scope['entries'] ?? [])),
        ];

        $result = Stress::measured(stress(Stress::HOST.'/api/v1/volunteer/events/'.($scope['event'] ?? 0).'/results')
            ->post($payload)
            ->headers([...$headers, 'Content-Type' => 'application/json', 'Idempotency-Key' => (string) Str::uuid()])
            ->concurrently(Stress::STORM_CLIENTS)
            ->for(Stress::STORM_SECONDS)->seconds()->run());

        expect($result->requests()->count())->toBeGreaterThan(1)
            ->and($result->requests()->failed()->count())->toBe(0)
            ->and(Stress::versionOf($headers, $scope['event'] ?? 0, $scope['round'] ?? null))->toBe(1);
    } finally {
        Stress::signOut($headers);
    }
})->skip(fn (): bool => ! Stress::hasVolunteer(), 'Set SEMS_STRESS_VOLUNTEER and SEMS_STRESS_VOLUNTEER_PASSWORD in the shell to sign in as a demo volunteer.');
