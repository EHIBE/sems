<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\AccountAccessRevoker;

it('rotates the remember token when it ends every session so that a stored remember cookie stops working', function (): void {
    $user = User::factory()->tabulator()->createOne();
    $user->forceFill(['remember_token' => 'remember-cookie-token'])->save();

    resolve(AccountAccessRevoker::class)->revoke($user);

    $user->refresh();

    expect($user->remember_token)->not->toBeNull();
    expect($user->remember_token)->not->toBe('remember-cookie-token');
    expect(strlen((string) $user->remember_token))->toBe(60);
});

it('keeps the remember token when the sessions are left alone', function (): void {
    $user = User::factory()->tabulator()->createOne();
    $user->forceFill(['remember_token' => 'remember-cookie-token'])->save();

    resolve(AccountAccessRevoker::class)->revoke($user, endSessions: false);

    expect($user->refresh()->remember_token)->toBe('remember-cookie-token');
});
