<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

final readonly class ReverbTargetData
{
    public function __construct(
        public string $host,
        public int $port,
        public bool $isBroadcastDriver,
    ) {}

    public function address(): string
    {
        return $this->host.':'.$this->port;
    }
}
