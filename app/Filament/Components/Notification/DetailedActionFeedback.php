<?php

declare(strict_types=1);

namespace App\Filament\Components\Notification;

use App\Shared\Core\Problems\ProblemException;
use Filament\Support\Exceptions\Halt;

final class DetailedActionFeedback
{
    public static function halt(ProblemException $exception): never
    {
        DetailedProblemNotification::make($exception)->send();

        throw (new Halt)->rollBackDatabaseTransaction();
    }
}
