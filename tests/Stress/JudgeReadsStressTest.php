<?php

declare(strict_types=1);

use Tests\Stress\Stress;
use Tests\TestCase;

use function Pest\Stressless\stress;

uses(TestCase::class);

it('serves every judge read to one signed-in judge within the limit and refuses the volunteer reads every time', function (): void {
    $headers = Stress::signInJudge();

    try {
        $round = '/api/v1/judge/rounds/'.Stress::firstId('/api/v1/judge/assignments', 'rounds.0.id', $headers);
        $reads = ['/api/v1/me', '/api/v1/judge/assignments', $round, $round.'/my-scores'];

        foreach ($reads as $path) {
            $result = Stress::measured(stress(Stress::HOST.$path)->headers($headers)->for(Stress::LIMITED_SECONDS)->seconds()->run());

            expect($result->requests()->count())->toBeGreaterThan(0)
                ->and($result->requests()->failed()->count())->toBe(0);
        }

        $refused = Stress::measured(stress(Stress::HOST.'/api/v1/volunteer/assignments')->headers($headers)->for(Stress::LIMITED_SECONDS)->seconds()->run());

        expect($refused->requests()->count())->toBeGreaterThan(0)
            ->and($refused->requests()->failed()->count())->toBe($refused->requests()->count());
    } finally {
        Stress::signOut($headers);
    }
})->skip(fn (): bool => ! Stress::hasJudge(), 'Set SEMS_STRESS_JUDGE and SEMS_STRESS_JUDGE_PIN in the shell to sign in as a demo judge of an open event.');
