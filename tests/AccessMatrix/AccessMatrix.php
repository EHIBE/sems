<?php

declare(strict_types=1);

namespace Tests\AccessMatrix;

use App\Features\Accounts\Models\User;
use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Features\Settings\Enums\SettingGroup;
use App\Features\Settings\Models\Setting;
use Illuminate\Auth\AuthManager;
use Illuminate\Support\Facades\Gate;

use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

final class AccessMatrix
{
    public const array ACTORS = ['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge', 'guest'];

    /**
     * @return array<int, string>
     */
    public static function openRoutes(): array
    {
        return [];
    }

    /**
     * @return array<int, MatrixRow>
     */
    public static function rows(): array
    {
        return [
            MatrixRow::ability(
                'directory.manage',
                ['jpg_admin', 'ssg_officer'],
                fn (User $actor): bool => resolve(DirectoryAccess::class)->canManage($actor->toActorData()),
            ),
            MatrixRow::ability(
                'settings.update',
                ['jpg_admin', 'ssg_officer'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', [Setting::class, SettingGroup::Privacy]),
            ),
            MatrixRow::ability(
                'settings.update.thresholds',
                ['jpg_admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', [Setting::class, SettingGroup::Thresholds]),
            ),
            MatrixRow::ability(
                'settings.update.flags',
                ['jpg_admin'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', [Setting::class, SettingGroup::Flags]),
            ),
            MatrixRow::ability(
                'audit.view',
                ['jpg_admin', 'coa_member'],
                fn (User $actor): bool => Gate::forUser($actor)->allows('viewAny', AuditLogEntry::class),
            ),
            MatrixRow::ability(
                'audit.modify',
                [],
                fn (User $actor): bool => Gate::forUser($actor)->allows('update', AuditLogEntry::class) || Gate::forUser($actor)->allows('delete', AuditLogEntry::class),
            ),
            MatrixRow::ability(
                'accounts.create_staff',
                ['jpg_admin'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('createStaff', User::class),
            ),
            MatrixRow::ability(
                'accounts.manage_volunteer',
                ['jpg_admin', 'ssg_officer'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('createVolunteer', User::class),
            ),
            MatrixRow::ability(
                'accounts.deactivate',
                ['jpg_admin', 'ssg_officer'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('deactivate', User::factory()->volunteer()->create()),
            ),
            MatrixRow::ability(
                'accounts.deactivate.staff',
                ['jpg_admin'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('deactivate', User::factory()->coaMember()->create()),
            ),
            MatrixRow::ability(
                'accounts.reset_password',
                ['jpg_admin', 'ssg_officer'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('resetPassword', User::factory()->volunteer()->create()),
            ),
            MatrixRow::ability(
                'accounts.reset_password.staff',
                ['jpg_admin'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('resetPassword', User::factory()->coaMember()->create()),
            ),
            MatrixRow::ability(
                'accounts.change_password',
                ['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff', 'volunteer'],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('changePassword', $actor),
            ),
            MatrixRow::ability(
                'accounts.change_password.other',
                [],
                fn (User $actor): bool => Gate::forUser($actor->toActorData())->allows('changePassword', User::factory()->volunteer()->create()),
            ),
            MatrixRow::route(
                'api.auth.logout',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'postJson', 'api.auth.logout'),
            ),
            MatrixRow::route(
                'api.me',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'getJson', 'api.me'),
            ),
            MatrixRow::route(
                'api.me.password',
                ['volunteer'],
                fn (User $actor): bool => self::apiAllows($actor, 'postJson', 'api.me.password'),
            ),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function abilities(): array
    {
        return self::keys('ability');
    }

    /**
     * @return array<int, string>
     */
    public static function routes(): array
    {
        return self::keys('route');
    }

    public static function apiAllows(User $actor, string $verb, string $routeName): bool
    {
        resolve(AuthManager::class)->forgetGuards();

        $login = postJson(route('api.auth.volunteer.login'), ['username' => $actor->username, 'password' => 'password']);
        $token = $login->json('token');

        if (! is_string($token)) {
            return false;
        }

        resolve(AuthManager::class)->forgetGuards();

        $response = $verb === 'getJson'
            ? withToken($token)->getJson(route($routeName))
            : withToken($token)->postJson(route($routeName), []);

        return ! in_array($response->status(), [401, 403], true);
    }

    /**
     * @return array<int, string>
     */
    private static function keys(string $kind): array
    {
        $keys = [];

        foreach (self::rows() as $row) {
            if ($row->kind === $kind) {
                $keys[] = $row->key;
            }
        }

        return $keys;
    }
}
