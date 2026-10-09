<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Support;

use App\Shared\Core\Problems\ProblemException;
use Filament\Notifications\Notification;

final class ProblemNotification
{
    public static function make(ProblemException $exception): Notification
    {
        return Notification::make()
            ->danger()
            ->title($exception->problemType()->title())
            ->body($exception->problemDetail());
    }
}
