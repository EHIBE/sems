<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Http\Request;

final class ThrowingBroadcaster implements Broadcaster
{
    public int $calls = 0;

    public function __construct(private readonly string $message) {}

    /**
     * @param  Request  $request
     */
    public function auth($request): mixed
    {
        return null;
    }

    /**
     * @param  Request  $request
     * @param  mixed  $result
     */
    public function validAuthenticationResponse($request, $result): mixed
    {
        return null;
    }

    /**
     * @param  array<mixed>  $channels
     * @param  string  $event
     * @param  array<mixed>  $payload
     */
    public function broadcast(array $channels, $event, array $payload = []): void
    {
        $this->calls++;

        throw new BroadcastException($this->message);
    }
}
