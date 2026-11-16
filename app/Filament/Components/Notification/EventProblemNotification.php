<?php

declare(strict_types=1);

namespace App\Filament\Components\Notification;

use App\Features\Events\Exceptions\PointsTableLockedException;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\BrandingLabel;
use Filament\Notifications\Notification;

final class EventProblemNotification
{
    public static function make(ProblemException $exception): Notification
    {
        $notification = Notification::make()
            ->danger()
            ->title($exception->problemType()->title())
            ->body($exception->problemDetail());

        if ($exception instanceof PointsTableLockedException) {
            return $notification
                ->title('Locked by an approved result')
                ->body($exception->problemDetail().'. Request a reopen from '.BrandingLabel::tabulator().', then try again.')
                ->persistent();
        }

        return $notification;
    }
}
