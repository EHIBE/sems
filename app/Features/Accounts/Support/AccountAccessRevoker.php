<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

final readonly class AccountAccessRevoker
{
    public function __construct(private ConnectionInterface $db) {}

    public function revoke(User $user, bool $endSessions = true, ?int $keepTokenId = null): void
    {
        $tokens = $user->tokens();

        if ($keepTokenId !== null) {
            $tokens = $tokens->where('id', '!=', $keepTokenId);
        }

        $tokens->delete();

        if ($endSessions) {
            $this->db->table('sessions')->where('user_id', $user->id)->delete();
            $this->rotateRememberToken($user);
        }
    }

    public function endOtherSessions(User $user, string $keepSessionId): void
    {
        $this->db->table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $keepSessionId)
            ->delete();

        $this->rotateRememberToken($user);
    }

    private function rotateRememberToken(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }
}
