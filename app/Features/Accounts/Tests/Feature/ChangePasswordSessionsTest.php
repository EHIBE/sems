<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\ChangePasswordAction;
use App\Features\Accounts\DTOs\ChangePasswordData;
use App\Features\Accounts\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

beforeEach(function (): void {
    Password::defaults(static fn (): ?Password => null);
});

function passwordChangeSession(string $id, ?int $userId): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $userId,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => '',
        'last_activity' => 1,
    ]);
}

it('ends every other web session of the account and keeps the one that made the change', function (): void {
    $user = User::factory()->tabulator()->createOne();
    $someoneElse = User::factory()->tabulator()->createOne();
    $user->forceFill(['remember_token' => 'remember-cookie-token'])->save();

    passwordChangeSession('kept-session', $user->id);
    passwordChangeSession('stolen-session', $user->id);
    passwordChangeSession('another-device', $user->id);
    passwordChangeSession('unrelated-session', $someoneElse->id);

    resolve(ChangePasswordAction::class)->execute(
        $user->toActorData(),
        new ChangePasswordData('password', 'A-new-password-2026', keepSessionId: 'kept-session'),
    );

    $remaining = DB::table('sessions')->where('user_id', $user->id)->pluck('id')->all();

    expect($remaining)->toBe(['kept-session']);
    expect(DB::table('sessions')->where('user_id', $someoneElse->id)->count())->toBe(1);
    expect($user->refresh()->remember_token)->not->toBe('remember-cookie-token');
});

it('leaves the web sessions alone when the change did not come from a web session', function (): void {
    $user = User::factory()->tabulator()->createOne();

    passwordChangeSession('some-session', $user->id);

    resolve(ChangePasswordAction::class)->execute(
        $user->toActorData(),
        new ChangePasswordData('password', 'A-new-password-2026'),
    );

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1);
});
