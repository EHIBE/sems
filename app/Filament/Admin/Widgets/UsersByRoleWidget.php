<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountCounts;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

final class UsersByRoleWidget extends Widget
{
    protected static ?int $sort = 80;

    protected string $view = 'filament.widgets.count-list';

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 2, 'xl' => 1];

    public static function canView(): bool
    {
        return self::allowed();
    }

    /**
     * @return array{heading: string, description: string, rows: list<array{label: string, value: int, url: ?string}>, note: ?string, noteTone: string, noteIcon: Heroicon}
     */
    protected function getViewData(): array
    {
        $data = [
            'heading' => 'Accounts by role',
            'description' => 'Counts only, no personal data.',
            'rows' => [],
            'note' => null,
            'noteTone' => 'gray',
            'noteIcon' => Heroicon::OutlinedNoSymbol,
        ];

        if (! self::allowed()) {
            return $data;
        }

        $counts = AccountCounts::byRole();
        $inactive = AccountCounts::inactive();

        foreach ([Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication, Role::Volunteer] as $role) {
            $data['rows'][] = [
                'label' => $this->roleHeading($role),
                'value' => $counts[$role->value] ?? 0,
                'url' => $this->listUrl('role', $role->value, $role->isStaff()),
            ];
        }

        $data['rows'][] = ['label' => 'Inactive accounts', 'value' => $inactive, 'url' => $this->listUrl('active', '0', true)];
        $data['note'] = $inactive === 0 ? 'Everyone can sign in.' : 'Inactive accounts cannot sign in until reactivated.';
        $data['noteTone'] = $inactive === 0 ? 'gray' : 'warning';
        $data['noteIcon'] = $inactive === 0 ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedNoSymbol;

        return $data;
    }

    private function roleHeading(Role $role): string
    {
        return match ($role) {
            Role::SuperAdmin => 'Super administrators',
            Role::Admin => 'JPG administrators',
            Role::Organizer => 'SSG officers',
            Role::Tabulator => 'COA members',
            Role::Publication => 'TVP staff',
            Role::Volunteer => 'Volunteers',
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
