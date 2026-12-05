<?php

declare(strict_types=1);

namespace App\Features\Notifications\Exceptions;

use RuntimeException;

final class DeliveryFailedException extends RuntimeException
{
    public static function webPushRefused(): self
    {
        return new self('The push service did not accept the notice.');
    }

    public static function webPushExpired(): self
    {
        return new self('Every subscription had expired and was removed.');
    }
}
