<?php

declare(strict_types=1);

namespace App\Filament\Components\Notification;

use App\Shared\Core\Problems\ProblemException;
use Filament\Support\Exceptions\Halt;

final class EventActionFeedback
{
    public static function halt(ProblemException $exception): never
    {
        EventProblemNotification::make($exception)->send();

        throw (new Halt)->rollBackDatabaseTransaction();
    }
}
