<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\DTOs\NotificationMessage;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final readonly class FilamentMessage
{
    /**
     * @return array<string, mixed>
     */
    public function payload(NotificationMessage $message): array
    {
        $tone = $message->type->tone();
        $title = $message->eventName === null
            ? $message->type->label()
            : $message->type->label().': '.$message->eventName;

        return Notification::make()
            ->title(e($title))
            ->body(e($message->summary))
            ->status($tone)
            ->icon($this->icon($tone))
            ->iconColor($tone)
            ->actions([
                Action::make('open')->label('Open')->url($message->url)->button(),
            ])
            ->getDatabaseMessage();
    }

    private function icon(string $tone): Heroicon
    {
        return match ($tone) {
            'success' => Heroicon::OutlinedCheckCircle,
            'danger' => Heroicon::OutlinedXCircle,
            'warning' => Heroicon::OutlinedExclamationTriangle,
            default => Heroicon::OutlinedInformationCircle,
        };
    }
}
