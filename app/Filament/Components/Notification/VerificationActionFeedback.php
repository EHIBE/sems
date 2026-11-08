<?php

declare(strict_types=1);

namespace App\Filament\Components\Notification;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Verification\Exceptions\ClaimHeldException;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Exceptions\LockBlockedException;
use App\Shared\Core\Problems\ProblemException;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Cancel;
use Filament\Support\Exceptions\Halt;

final class VerificationActionFeedback
{
    public static function halt(ProblemException $exception): never
    {
        self::notification($exception)->send();

        $stop = self::keepsForm($exception) ? new Halt : new Cancel;

        throw $stop->rollBackDatabaseTransaction();
    }

    public static function notification(ProblemException $exception): Notification
    {
        if ($exception instanceof VersionConflictException || $exception instanceof ClaimHeldException) {
            return Notification::make()->warning()->title('Already handled')->body(self::conflictBody($exception));
        }

        if ($exception instanceof LockBlockedException) {
            return Notification::make()->warning()->title('Cannot lock yet')->body($exception->problemDetail());
        }

        return Notification::make()->danger()->title($exception->problemType()->title())->body(self::detail($exception));
    }

    private static function keepsForm(ProblemException $exception): bool
    {
        return $exception instanceof InvalidDecisionException || $exception instanceof InvalidResultException;
    }

    private static function conflictBody(ProblemException $exception): string
    {
        $current = $exception->problemExtensions()['current'] ?? null;
        $state = is_array($current) && is_string($current['state'] ?? null) ? VersionState::tryFrom($current['state']) : null;

        return $state instanceof VersionState
            ? $exception->problemDetail().' The result is now "'.$state->label().'". The page shows the current state.'
            : $exception->problemDetail();
    }

    private static function detail(ProblemException $exception): string
    {
        $errors = $exception->problemExtensions()['errors'] ?? null;
        $messages = [];

        foreach (is_array($errors) ? $errors : [] as $fieldMessages) {
            foreach (is_array($fieldMessages) ? $fieldMessages : [] as $message) {
                if (is_string($message)) {
                    $messages[] = $message;
                }
            }
        }

        return trim($exception->problemDetail().' '.implode(' ', array_slice($messages, 0, 3)));
    }
}
