<?php

declare(strict_types=1);

namespace Tests\Spikes\Support;

final class SpikeProbe
{
    /**
     * @var array<int, int|string>
     */
    public array $calls = [];

    public function record(int|string $key): void
    {
        $this->calls[] = $key;
    }
}
