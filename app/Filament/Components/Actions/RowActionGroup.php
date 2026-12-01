<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;

final class RowActionGroup
{
    /**
     * @param  array<int, Action|ActionGroup>  $actions
     */
    public static function make(array $actions): ActionGroup
    {
        return ActionGroup::make($actions)
            ->label('Actions')
            ->icon(Heroicon::EllipsisVertical)
            ->tooltip('Actions');
    }

    /**
     * @param  array<int, Action|ActionGroup>  $actions
     * @return array<int, Action|ActionGroup>
     */
    public static function wrap(array $actions): array
    {
        return count($actions) > 1 ? [self::make($actions)] : $actions;
    }
}
