<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

use JsonException;

final readonly class SnapshotJson
{
    private const int FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function encode(array $payload): string
    {
        return json_encode($payload, self::FLAGS);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function decode(string $json): ?array
    {
        try {
            $decoded = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (! is_array($decoded)) {
            return null;
        }

        $payload = [];

        foreach ($decoded as $key => $value) {
            if (! is_string($key)) {
                return null;
            }

            $payload[$key] = $value;
        }

        return $payload;
    }

    public function etag(int $version, string $json): string
    {
        return '"v'.$version.'-'.substr(hash('sha256', $json), 0, 12).'"';
    }
}
