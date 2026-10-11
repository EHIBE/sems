<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Support;

use App\Features\Editions\Contracts\CurrentEdition;

final class ViewedEdition
{
    public static function isRehearsal(): bool
    {
        return resolve(CurrentEdition::class)->resolve()?->isRehearsal() === true;
    }
}
