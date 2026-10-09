<?php

declare(strict_types=1);

namespace Tests\Fixtures\Features\Beta\Filament\Ssg\Resources;

use App\Features\Accounts\Models\User;
use Filament\Resources\Resource;

final class BetaResource extends Resource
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
