<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Http\Request;
use LogicException;
use Stringable;

final class RecordingBroadcaster implements Broadcaster
{
    /**
     * @var list<array{channels: list<string>, event: string, payload: array<mixed>}>
     */
    public array $sent = [];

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
        $names = [];

        foreach ($channels as $channel) {
            $names[] = is_string($channel) || $channel instanceof Stringable ? (string) $channel : throw new LogicException('Unexpected channel.');
        }

        $this->sent[] = ['channels' => $names, 'event' => $event, 'payload' => $payload];
    }

    /**
     * @return list<string>
     */
    public function channelNames(): array
    {
        $names = [];

        foreach ($this->sent as $call) {
            array_push($names, ...$call['channels']);
        }

        return $names;
    }
}
