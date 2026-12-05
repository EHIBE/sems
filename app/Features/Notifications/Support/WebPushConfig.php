<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use Illuminate\Contracts\Config\Repository;

final readonly class WebPushConfig
{
    public function __construct(private Repository $config) {}

    public function isConfigured(): bool
    {
        return $this->publicKey() !== '' && $this->privateKey() !== '' && $this->subject() !== '';
    }

    public function publicKey(): string
    {
        return $this->value('public_key');
    }

    public function privateKey(): string
    {
        return $this->value('private_key');
    }

    public function subject(): string
    {
        return $this->value('subject');
    }

    private function value(string $key): string
    {
        $value = $this->config->get('services.webpush.'.$key);

        return is_string($value) ? trim($value) : '';
    }
}
