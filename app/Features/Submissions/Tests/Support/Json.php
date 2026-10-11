<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

final class Json
{
    /**
     * @param  TestResponse<Response>  $response
     * @return array<string, mixed>
     */
    public static function object(TestResponse $response, ?string $path = null): array
    {
        $value = $response->json($path);
        $object = [];

        if (! is_array($value)) {
            return $object;
        }

        foreach ($value as $key => $child) {
            $object[(string) $key] = $child;
        }

        return $object;
    }

    /**
     * @param  TestResponse<Response>  $response
     * @return list<string>
     */
    public static function keys(TestResponse $response, ?string $path = null): array
    {
        return array_keys(self::object($response, $path));
    }

    /**
     * @param  TestResponse<Response>  $response
     * @return list<string>
     */
    public static function strings(TestResponse $response, string $path): array
    {
        $value = $response->json($path);
        $strings = [];

        foreach (is_array($value) ? $value : [] as $item) {
            if (is_string($item)) {
                $strings[] = $item;
            }
        }

        return $strings;
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    public static function string(TestResponse $response, string $path): ?string
    {
        $value = $response->json($path);

        return is_string($value) ? $value : null;
    }
}
