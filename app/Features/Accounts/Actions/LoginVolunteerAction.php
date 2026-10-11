<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Features\Accounts\DTOs\IssuedTokenData;
use App\Features\Accounts\DTOs\LoginVolunteerData;
use App\Features\Accounts\Exceptions\InvalidCredentialsException;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountRules;
use App\Features\Accounts\Support\ProfileFactory;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Authorization\TokenAbilities;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Hashing\Hasher;

final readonly class LoginVolunteerAction
{
    public const int TOKEN_LIFETIME_DAYS = 14;

    public function __construct(
        private Hasher $hasher,
        private Clock $clock,
        private ProfileFactory $profiles,
        private AuditRecorder $audit,
    ) {}

    public function execute(LoginVolunteerData $data): IssuedTokenData
    {
        $username = AccountRules::normalizeUsername($data->username);
        $user = User::query()->where('username', $username)->first();

        if ($user === null) {
            $this->hasher->make($data->password);

            $this->reject($username, null, 'unknown_username');
        }

        if (! $this->hasher->check($data->password, $user->password)) {
            $this->reject($username, $user, 'wrong_password');
        }

        if (! $user->active) {
            $this->reject($username, $user, 'inactive_account');
        }

        if ($user->role !== Role::Volunteer) {
            $this->reject($username, $user, 'not_a_volunteer');
        }

        $expiresAt = $this->clock->now()->addDays(self::TOKEN_LIFETIME_DAYS);
        $token = $user->createToken('volunteer-pwa', [TokenAbilities::VOLUNTEER], $expiresAt);

        return new IssuedTokenData(
            $token->plainTextToken,
            $expiresAt,
            $this->profiles->forUser($user, [TokenAbilities::VOLUNTEER]),
        );
    }

    private function reject(string $username, ?User $user, string $reason): never
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthLoginFailed,
            actor: ActorData::system(),
            subject: $user instanceof User ? AuditSubject::User : null,
            subjectId: $user?->id,
            after: ['username' => mb_substr($username, 0, 64)],
            reason: $reason,
        ));

        throw new InvalidCredentialsException;
    }
}
