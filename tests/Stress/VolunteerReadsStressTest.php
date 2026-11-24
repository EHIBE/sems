<?php

declare(strict_types=1);

use Tests\Stress\Stress;
use Tests\TestCase;

use function Pest\Stressless\stress;

uses(TestCase::class);

it('serves every volunteer read to one signed-in volunteer within the limit and refuses the judge reads every time', function (): void {
    $headers = Stress::signInVolunteer();

    try {
        $eventId = Stress::firstId('/api/v1/volunteer/assignments', 'data.0.id', $headers);
        $reads = ['/api/v1/me', '/api/v1/volunteer/assignments', '/api/v1/volunteer/results', '/api/v1/volunteer/events/'.$eventId];

        foreach ($reads as $path) {
            $result = Stress::measured(stress(Stress::HOST.$path)->headers($headers)->for(Stress::LIMITED_SECONDS)->seconds()->run());

            expect($result->requests()->count())->toBeGreaterThan(0)
                ->and($result->requests()->failed()->count())->toBe(0);
        }

        $refused = Stress::measured(stress(Stress::HOST.'/api/v1/judge/assignments')->headers($headers)->for(Stress::LIMITED_SECONDS)->seconds()->run());

        expect($refused->requests()->count())->toBeGreaterThan(0)
            ->and($refused->requests()->failed()->count())->toBe($refused->requests()->count());
    } finally {
        Stress::signOut($headers);
    }
})->skip(fn (): bool => ! Stress::hasVolunteer(), 'Set SEMS_STRESS_VOLUNTEER and SEMS_STRESS_VOLUNTEER_PASSWORD in the shell to sign in as a demo volunteer.');
