<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use Psr\Log\AbstractLogger;
use Stringable;

final class RecordingLogger extends AbstractLogger
{
    /**
     * @var array<int, array{string, string, array<mixed, mixed>}>
     */
    public array $records = [];

    /**
     * @param  mixed  $level
     * @param  array<mixed, mixed>  $context
     */
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = [is_string($level) ? $level : '', (string) $message, $context];
    }
}
