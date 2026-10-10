<?php

declare(strict_types=1);

namespace App\Features\Notifications\Events;

use App\Features\Notifications\DTOs\NotificationMessage;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class BroadcastNotification implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    /**
     * @param  list<string>  $channels
     */
    public function __construct(
        public array $channels,
        public NotificationMessage $message,
    ) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return array_map(
            static fn (string $name): PrivateChannel => new PrivateChannel($name),
            $this->channels,
        );
    }

    public function broadcastAs(): string
    {
        return $this->message->type->value;
    }

    /**
     * @return array{type: string, edition: string|null, event: string|null, category: string|null, status: string, summary: string, url: string, occurred_at: string}
     */
    public function broadcastWith(): array
    {
        return $this->message->toPayload();
    }
}
