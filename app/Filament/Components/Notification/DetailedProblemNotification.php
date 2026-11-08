<?php

declare(strict_types=1);

namespace App\Filament\Components\Notification;

use App\Shared\Core\Problems\ProblemException;
use Filament\Notifications\Notification;

final class DetailedProblemNotification
{
    public static function make(ProblemException $exception): Notification
    {
        return Notification::make()
            ->danger()
            ->title($exception->problemType()->title())
            ->body(self::body($exception));
    }

    private static function body(ProblemException $exception): string
    {
        $errors = $exception->problemExtensions()['errors'] ?? [];
        $messages = [];

        foreach (is_array($errors) ? $errors : [] as $fieldMessages) {
            foreach (is_array($fieldMessages) ? $fieldMessages : [] as $message) {
                if (is_string($message)) {
                    $messages[] = $message;
                }
            }
        }

        return implode(' ', [$exception->problemDetail(), ...array_slice(array_values(array_unique($messages)), 0, 3)]);
    }
}
