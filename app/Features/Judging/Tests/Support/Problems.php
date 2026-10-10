<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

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
}
