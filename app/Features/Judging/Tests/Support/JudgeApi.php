<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use Illuminate\Auth\AuthManager;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

use function Pest\Laravel\flushHeaders;
use function Pest\Laravel\json;
use function Pest\Laravel\withToken;

final class JudgeApi
{
    /**
     * @param  array<array-key, mixed>  $data
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public static function json(string $method, string $uri, ?string $token = null, array $data = [], array $headers = []): TestResponse
    {
        resolve(AuthManager::class)->forgetGuards();
        flushHeaders();

        if ($token !== null) {
            withToken($token);
        }

        return json($method, $uri, $data, $headers);
    }

    /**
     * @param  array<array-key, mixed>  $scores
     * @return array{revision: int, scores: array<array-key, mixed>}
     */
    public static function payload(int $revision, array $scores): array
    {
        return ['revision' => $revision, 'scores' => $scores];
    }

    public static function url(string $name, int $round = 0): string
    {
        return route($name, $round === 0 ? [] : ['round' => $round], false);
    }

    /**
     * @param  TestResponse<Response>  $response
     * @return array<string, mixed>
     */
    public static function body(TestResponse $response): array
    {
        $value = $response->json();
        $body = [];

        foreach (is_array($value) ? $value : [] as $key => $child) {
            $body[(string) $key] = $child;
        }

        return $body;
    }

    /**
     * @param  TestResponse<Response>  $response
     * @return array<array-key, mixed>
     */
    public static function errors(TestResponse $response): array
    {
        return self::arrayOf(self::body($response)['errors'] ?? null);
    }

    /**
     * @return array<array-key, mixed>
     */
    public static function arrayOf(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return list<string> The dotted path of every string key, list positions left out
     */
    public static function keyPaths(mixed $value, string $prefix = ''): array
    {
        if (! is_array($value)) {
            return [];
        }

        $paths = [];

        foreach ($value as $key => $child) {
            if (! is_string($key)) {
                $paths = [...$paths, ...self::keyPaths($child, $prefix)];

                continue;
            }

            $path = $prefix === '' ? $key : $prefix.'.'.$key;
            $paths[] = $path;
            $paths = [...$paths, ...self::keyPaths($child, $path)];
        }

        return $paths;
    }

    /**
     * @return list<string>
     */
    public static function keys(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $keys = [];

        foreach ($value as $key => $child) {
            if (is_string($key)) {
                $keys[] = $key;
            }

            $keys = [...$keys, ...self::keys($child)];
        }

        return $keys;
    }
}
