<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use App\Features\Notifications\Contracts\WebPushGateway;
use App\Features\Notifications\DTOs\PushReport;
use App\Features\Notifications\DTOs\PushTarget;

final class FakePushGateway implements WebPushGateway
{
    /**
     * @var list<array{endpoint: string, payload: string}>
     */
    public array $sent = [];

    /**
     * @param  array<string, PushReport>  $reports  The report for an endpoint, delivered when none is set
     */
    public function __construct(
        private readonly bool $configured = true,
        private readonly array $reports = [],
    ) {}

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function send(PushTarget $target, string $payload): PushReport
    {
        $this->sent[] = ['endpoint' => $target->endpoint, 'payload' => $payload];

        return $this->reports[$target->endpoint] ?? new PushReport(true);
    }
}
