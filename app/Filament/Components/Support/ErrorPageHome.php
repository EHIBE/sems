<?php

declare(strict_types=1);

namespace App\Filament\Components\Support;

use App\Features\Accounts\Models\User;
use App\Filament\Components\Panel\StaffPanel;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;

final class ErrorPageHome
{
    /**
     * @return array{url: string, label: string}
     */
    public static function link(): array
    {
        try {
            $panel = self::ownPanel();

            if ($panel instanceof StaffPanel) {
                return ['url' => $panel->homeUrl(), 'label' => 'Go to the '.$panel->label().' panel'];
            }
        } catch (QueryException $queryException) {
            report($queryException);
        }

        return ['url' => url('/'), 'label' => 'Go to the SEMS home page'];
    }

    private static function ownPanel(): ?StaffPanel
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->isActive()) {
            return null;
        }

        return StaffPanel::forRole($user->role);
    }
}
