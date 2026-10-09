<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Actions;

use App\Features\Accounts\Actions\DeactivateAccountAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Exceptions\ForbiddenAccountOperationException;
use App\Features\Accounts\Filament\Support\AccountFeedback;
use App\Features\Accounts\Filament\Support\CurrentActor;
use App\Features\Accounts\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

final class DeactivateAccountTableAction extends Action
{
    public static function getDefaultName(): string
    {
        return 'deactivate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Deactivate')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->authorize('deactivate')
            ->visible(fn (User $record): bool => $record->active)
            ->requiresConfirmation()
            ->modalHeading('Deactivate this account?')
            ->modalDescription('Its sign-in tokens and sessions end immediately. The account can be reactivated later.')
            ->schema([Textarea::make('reason')->maxLength(500)])
            ->successNotificationTitle('Account deactivated')
            ->action(function (User $record, array $data, DeactivateAccountAction $deactivate, Action $action): void {
                /** @var array<string, mixed> $data */
                try {
                    $deactivate->execute(CurrentActor::data(), new AccountTargetData($record->id, AccountFeedback::reasonFrom($data)));
                } catch (ValidationException|ForbiddenAccountOperationException $exception) {
                    AccountFeedback::failed('The account was not deactivated', $exception);

                    $action->halt();
                }
            });
    }
}
