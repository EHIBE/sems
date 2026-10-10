<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

use App\Shared\Core\Problems\ProblemException;

final class Problems
{
    /**
     * @return array<string, list<string>>
     */
    public static function errors(ProblemException $exception): array
    {
        $raw = $exception->problemExtensions()['errors'] ?? [];
        $errors = [];

        if (! is_array($raw)) {
            return $errors;
        }

        foreach ($raw as $field => $messages) {
            $errors[(string) $field] = [];

            foreach (is_array($messages) ? $messages : [] as $message) {
                if (is_string($message)) {
                    $errors[(string) $field][] = $message;
                }
            }
        }

        return $errors;
    }

    /**
     * @return array{version_number: int, state: string}|null
     */
    public static function current(ProblemException $exception): ?array
    {
        $current = $exception->problemExtensions()['current'] ?? null;

        if (! is_array($current) || ! is_int($current['version_number'] ?? null) || ! is_string($current['state'] ?? null)) {
            return null;
        }

        return ['version_number' => $current['version_number'], 'state' => $current['state']];
    }
}
