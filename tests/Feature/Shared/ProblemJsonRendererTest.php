<?php

declare(strict_types=1);

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function (): void {
    Route::middleware('api')->prefix('api/v1/probe')->group(function (): void {
        Route::get('protected', fn (): string => 'ok')->middleware('auth:sanctum');

        Route::post('validated', function (): never {
            throw ValidationException::withMessages(['entries.1.rank' => ['Ranks must be a valid ordering.']]);
        });

        Route::get('conflict', function (): never {
            throw new class('The result was already reviewed.', ['current' => ['version_number' => 2, 'state' => 'approved']]) extends ProblemException
            {
                public function problemType(): ProblemType
                {
                    return ProblemType::VersionConflict;
                }
            };
        });

        Route::get('boom', function (): never {
            throw new RuntimeException('database password is hunter2');
        });
    });
});

it('answers an unauthenticated api request with a problem document', function (): void {
    $response = getJson('/api/v1/probe/protected');

    $response->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson([
            'type' => 'https://sems.example/problems/unauthenticated',
            'title' => 'Unauthenticated',
            'status' => 401,
        ]);
});

it('lists field errors for a validation failure', function (): void {
    postJson('/api/v1/probe/validated')
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson([
            'type' => 'https://sems.example/problems/validation-failed',
            'status' => 422,
            'errors' => ['entries.1.rank' => ['Ranks must be a valid ordering.']],
        ]);
});

it('answers an unknown api route with a not-found problem', function (): void {
    getJson('/api/v1/probe/missing')
        ->assertNotFound()
        ->assertJson([
            'type' => 'https://sems.example/problems/not-found',
            'status' => 404,
        ]);
});

it('renders a domain problem exception with its own type and extensions', function (): void {
    getJson('/api/v1/probe/conflict')
        ->assertStatus(409)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'https://sems.example/problems/version-conflict',
            'title' => 'Version conflict',
            'status' => 409,
            'detail' => 'The result was already reviewed.',
            'current' => ['version_number' => 2, 'state' => 'approved'],
        ]);
});

it('never leaks exception detail on an unexpected error and returns a request id', function (): void {
    $response = getJson('/api/v1/probe/boom');

    $response->assertStatus(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/server-error')
        ->assertJsonPath('detail', 'An unexpected error occurred.');

    $response->assertJsonMissing(['detail' => 'database password is hunter2']);

    expect(str_contains(json_encode($response->json(), JSON_THROW_ON_ERROR), 'hunter2'))->toBeFalse()
        ->and($response->json('request_id'))->toBe($response->headers->get('X-Request-Id'));
});

it('uses the configured base url for problem types', function (): void {
    config(['sems.problem_base_url' => 'https://problems.test/']);

    getJson('/api/v1/probe/missing')
        ->assertJsonPath('type', 'https://problems.test/not-found');
});
