<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

use App\Features\Health\DTOs\ReverbTargetData;

final readonly class ReverbProbe
{
    public const float TIMEOUT_SECONDS = 1.0;

    public function isReachable(ReverbTargetData $target): bool
    {
        $address = $this->address($target);

        $socket = QuietCall::run(static fn () => stream_socket_client(address: $address, timeout: self::TIMEOUT_SECONDS));

        if ($socket === false) {
            return false;
        }

        fclose($socket);

        return true;
    }

    private function address(ReverbTargetData $target): string
    {
        $host = str_contains($target->host, ':') ? "[{$target->host}]" : $target->host;

        return "tcp://{$host}:{$target->port}";
    }
}
