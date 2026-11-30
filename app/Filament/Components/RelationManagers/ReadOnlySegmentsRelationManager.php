<?php

declare(strict_types=1);

namespace App\Filament\Components\RelationManagers;

final class ReadOnlySegmentsRelationManager extends SegmentsRelationManagerBase
{
    public function isReadOnly(): bool
    {
        return true;
    }
}
