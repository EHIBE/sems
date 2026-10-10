<?php

declare(strict_types=1);

namespace App\Features\Standings\Filament\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

final readonly class CurrentStandings
{
    public function __construct(
        private CurrentEdition $editions,
        private StandingsQuery $standings,
    ) {}

    public static function allows(Role $role): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return $user->toActorData()->hasRole($role) && Gate::forUser($user)->allows('viewAny', StandingSnapshot::class);
    }

    public function isRehearsal(): bool
    {
        return $this->editions->resolve()?->isRehearsal() === true;
    }

    public function official(Role $role): ?StandingsData
    {
        if (! self::allows($role)) {
            return null;
        }

        $edition = $this->editions->resolve();

        if (! $edition instanceof EditionData) {
            return null;
        }

        return $this->standings->latest($edition->id, StandingView::Official);
    }
}
