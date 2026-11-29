<?php

declare(strict_types=1);

namespace App\Filament\Components\RelationManagers;

final class ReadOnlyRoundsRelationManager extends RoundsRelationManagerBase
{
    public function isReadOnly(): bool
    {
        return true;
    }
}
