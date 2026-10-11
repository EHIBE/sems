<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Actions;

use App\Features\Accounts\Actions\ReactivateAccountAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Filament\Support\CurrentActor;
use App\Features\Accounts\Models\User;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class ReactivateAccountTableAction extends Action
{
    public static function getDefaultName(): string
    {
        return 'reactivate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Reactivate')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->authorize('reactivate')
            ->visible(fn (User $record): bool => ! $record->active)
            ->requiresConfirmation()
            ->modalHeading('Reactivate this account?')
            ->successNotificationTitle('Account reactivated')
            ->action(function (User $record, ReactivateAccountAction $reactivate): void {
                $reactivate->execute(CurrentActor::data(), new AccountTargetData($record->id));
            });
    }
}
