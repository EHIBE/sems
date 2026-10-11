<?php

declare(strict_types=1);

namespace App\Features\Standings\Filament\Support;

use App\Shared\Core\Problems\ProblemException;
use Filament\Support\Exceptions\Halt;

final class ActionFeedback
{
    public static function halt(ProblemException $exception): never
    {
        ProblemNotification::make($exception)->send();

        throw (new Halt)->rollBackDatabaseTransaction();
    }
}
