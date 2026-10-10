<?php

declare(strict_types=1);

namespace App\Features\Accounts\Tests\Support;

use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\Column;
use Livewire\Component;
use LogicException;

final class AccountsTableColumns
{
    /**
     * @return array<string, Column>
     */
    public static function of(Component $component): array
    {
        if (! $component instanceof ListRecords) {
            throw new LogicException('The component is not a resource list page.');
        }

        return $component->getTable()->getColumns();
    }
}
