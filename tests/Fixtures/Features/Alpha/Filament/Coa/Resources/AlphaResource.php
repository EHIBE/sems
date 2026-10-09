<?php

declare(strict_types=1);

namespace Tests\Fixtures\Features\Alpha\Filament\Coa\Resources;

use App\Features\Accounts\Models\User;
use Filament\Resources\Resource;

final class AlphaResource extends Resource
{
    protected static ?string $model = User::class;

    /**
     * @return array<string, never>
     */
    public static function getPages(): array
    {
        return [];
    }
}
