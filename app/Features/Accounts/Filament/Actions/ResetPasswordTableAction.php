<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Actions;

use App\Features\Accounts\Actions\ResetStaffPasswordAction;
use App\Features\Accounts\Actions\ResetVolunteerPasswordAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Filament\Support\AccountFeedback;
use App\Features\Accounts\Filament\Support\CurrentActor;
use App\Features\Accounts\Models\User;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class ResetPasswordTableAction extends Action
{
    public static function getDefaultName(): string
    {
        return 'resetPassword';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Reset password')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->authorize('resetPassword')
            ->requiresConfirmation()
            ->modalHeading('Reset the password?')
            ->modalDescription('A new password is generated and shown once. Existing tokens and sessions end, and the account must change it at the next sign-in.')
            ->action(function (User $record, ResetStaffPasswordAction $staff, ResetVolunteerPasswordAction $volunteer): void {
                $target = new AccountTargetData($record->id);
                $actor = CurrentActor::data();

                $created = $record->role->isStaff() ? $staff->execute($actor, $target) : $volunteer->execute($actor, $target);

                AccountFeedback::passwordIssued('Password reset', $created);
            });
    }
}
