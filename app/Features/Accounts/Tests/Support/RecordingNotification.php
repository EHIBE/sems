<?php

declare(strict_types=1);

namespace App\Features\Accounts\Tests\Support;

use Filament\Notifications\Notification;

final class RecordingNotification extends Notification
{
    /**
     * @var array<int, array<mixed, mixed>>
     */
    public static array $sent = [];

    public function send(): static
    {
        self::$sent[] = $this->toArray();

        return parent::send();
    }
}
