<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Features\Accounts\Actions\ResetStaffPasswordAction;
use App\Features\Accounts\Actions\ResetVolunteerPasswordAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\Models\User;
use App\Filament\Components\Concerns\CurrentActor;
use App\Filament\Components\Infolists\CredentialModal;
use App\Filament\Components\Notification\AccountFeedback;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

final class ResetPasswordTableAction extends Action
{
    public static function getDefaultName(): string
    {
        return 'resetPassword';
    }

    public static function showCredential(): Action
    {
        return CredentialModal::showAction(
            CredentialKey::PASSWORD,
            static fn (mixed $record): int => $record instanceof User ? $record->id : 0,
            static function (mixed $record): bool {
                $actor = CurrentActor::data();

                return $record instanceof User && $actor->impersonatorId === null && Gate::forUser($actor)->allows('resetPassword', $record);
            },
        );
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
            ->modalDescription('A new password is generated and can be reopened for 30 minutes. Existing tokens and sessions end, and the account must change it at the next sign-in.')
            ->action(function (User $record, ListRecords $livewire, ResetStaffPasswordAction $staff, ResetVolunteerPasswordAction $volunteer): void {
                $target = new AccountTargetData($record->id);
                $actor = CurrentActor::data();

                $created = $record->role->isStaff() ? $staff->execute($actor, $target) : $volunteer->execute($actor, $target);

                AccountFeedback::passwordIssued('Password reset', $created);

                $livewire->replaceMountedAction(CredentialModal::SHOW, [], ['table' => true, 'recordKey' => (string) $record->id]);
            });
    }
}
