<?php

declare(strict_types=1);

namespace App\Features\Accounts\Models;

use App\Features\Accounts\Models\Traits\Forms\UserFormTrait;
use App\Features\Accounts\Models\Traits\Tables\UserTableTrait;
use App\Shared\Authorization\ActivityAware;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\PasswordChangeAware;
use App\Shared\Authorization\Role;
use App\Shared\Authorization\TokenBearer;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property string|null $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property Role $role
 * @property int|null $team_id
 * @property bool $active
 * @property bool $must_change_password
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection<int, PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 *
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable(['name', 'username', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
final class User extends Authenticatable implements ActivityAware, Actor, FilamentUser, PasswordChangeAware, TokenBearer
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;
    use SoftDeletes;
    use UserFormTrait;
    use UserTableTrait;

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    public function receivesBroadcastNotificationsOn(): string
    {
        return 'user.'.$this->id;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->active && $this->role->panelId() === $panel->getId();
    }

    public function toActorData(): ActorData
    {
        return new ActorData(ActorKind::User, $this->id, $this->role, $this->name);
    }

    public function canImpersonate(): bool
    {
        return Gate::forUser($this)->allows('impersonateAny', self::class);
    }

    public function canBeImpersonated(): bool
    {
        return Gate::allows('impersonate', $this);
    }

    public function mustChangePassword(): bool
    {
        return $this->must_change_password;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }
}
