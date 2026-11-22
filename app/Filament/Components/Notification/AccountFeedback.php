<?php

declare(strict_types=1);

namespace App\Filament\Components\Notification;

use App\Features\Accounts\DTOs\CreatedAccountData;
use App\Features\Accounts\Exceptions\ForbiddenAccountOperationException;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

final class AccountFeedback
{
    public static function passwordIssued(string $title, CreatedAccountData $created): void
    {
        Notification::make()
            ->success()
            ->persistent()
            ->title($title)
            ->body("Username: {$created->username}. Password: {$created->initialPassword}. It is shown once and must be changed at first sign-in.")
            ->send();
    }

    public static function failed(string $title, ValidationException|ForbiddenAccountOperationException|AuthorizationException $exception): void
    {
        $message = $exception instanceof ValidationException
            ? implode(' ', $exception->validator->errors()->all())
            : $exception->getMessage();

        Notification::make()
            ->danger()
            ->title($title)
            ->body($message)
            ->send();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function reasonFrom(array $data): ?string
    {
        $reason = $data['reason'] ?? null;

        return is_string($reason) && trim($reason) !== '' ? trim($reason) : null;
    }

    public static function formErrors(ValidationException $exception): ValidationException
    {
        $messages = [];

        foreach ($exception->errors() as $field => $errors) {
            $messages['data.'.$field] = $errors;
        }

        return ValidationException::withMessages($messages);
    }
}
