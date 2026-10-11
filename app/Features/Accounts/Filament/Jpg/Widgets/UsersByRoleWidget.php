<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Jpg\Widgets;

use App\Features\Accounts\Filament\Jpg\Resources\UserResource;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountCounts;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

final class UsersByRoleWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Accounts by role';

    protected ?string $description = 'How many accounts exist for each role. Counts only, no personal data.';

    protected int|array|null $columns = ['default' => 1, 'md' => 3];

    public static function canView(): bool
    {
        return self::allowed();
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        if (! self::allowed()) {
            return [];
        }

        $counts = AccountCounts::byRole();
        $inactive = AccountCounts::inactive();
        $stats = [];

        foreach ([Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer] as $role) {
            $stats[] = Stat::make($this->roleHeading($role), $counts[$role->value] ?? 0)
                ->description($this->roleDescription($role))
                ->descriptionIcon(UserResource::roleIcon($role))
                ->color(UserResource::roleColor($role))
                ->url($this->listUrl('role', $role->value, $role->isStaff()));
        }

        $stats[] = Stat::make('Inactive accounts', $inactive)
            ->description($inactive === 0 ? 'Everyone can sign in' : 'Cannot sign in until reactivated')
            ->descriptionIcon(Heroicon::OutlinedNoSymbol)
            ->color($inactive === 0 ? 'gray' : 'warning')
            ->url($this->listUrl('active', '0', true));

        return $stats;
    }

    private function roleHeading(Role $role): string
    {
        return match ($role) {
            Role::JpgAdmin => 'JPG administrators',
            Role::SsgOfficer => 'SSG officers',
            Role::CoaMember => 'COA members',
            Role::TvpStaff => 'TVP staff',
            Role::Volunteer => 'Volunteers',
        };
    }

    private function roleDescription(Role $role): string
    {
        return match ($role) {
            Role::JpgAdmin => 'Runs the system and its settings',
            Role::SsgOfficer => 'Manages editions, events and volunteers',
            Role::CoaMember => 'Verifies and approves results',
            Role::TvpStaff => 'Follows the live results feed',
            Role::Volunteer => 'Enters results from the venues',
        };
    }

    private function listUrl(string $filter, string $value, bool $linkable): ?string
    {
        if (! $linkable || ! UserResource::canAccess()) {
            return null;
        }

        return UserResource::getUrl('index', ['filters' => [$filter => ['value' => $value]]]);
    }

    private static function allowed(): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows('viewAnyStaff', User::class);
    }
}
