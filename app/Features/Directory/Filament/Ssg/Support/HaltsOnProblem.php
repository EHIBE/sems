<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Support;

use App\Shared\Core\Problems\ProblemException;
use Filament\Support\Exceptions\Halt;

trait HaltsOnProblem
{
    protected function haltWith(ProblemException $exception): never
    {
        ProblemNotification::make($exception)->send();

        throw (new Halt)->rollBackDatabaseTransaction();
    }
}
