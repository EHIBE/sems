<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Support;

use App\Features\Submissions\Models\ResultVersion;
use App\Shared\Authorization\Actor;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

final class ResultsWidgetAccess
{
    public static function allows(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof Actor && Gate::forUser($user)->allows('viewAny', ResultVersion::class);
    }
}
