<?php

declare(strict_types=1);

namespace App\Features\Notifications\Events;

use App\Features\Notifications\Broadcasting\ChannelName;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final class DatabaseNotificationsStored implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    public const string EVENT_NAME = 'database-notifications.sent';

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 15];

    /**
     * @param  list<int>  $userIds
     */
    public function __construct(public readonly array $userIds) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return array_map(
            static fn (int $userId): PrivateChannel => new PrivateChannel(ChannelName::user($userId)),
            $this->userIds,
        );
    }

    public function broadcastAs(): string
    {
        return self::EVENT_NAME;
    }

    /**
     * @return array<string, never>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
