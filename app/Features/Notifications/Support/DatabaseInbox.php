<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Exceptions\MissingNotifiableModelException;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\DatabaseNotification;
use Ramsey\Uuid\Uuid;

final readonly class DatabaseInbox
{
    private const int CHUNK = 200;

    public function __construct(
        private FilamentMessage $messages,
        private Clock $clock,
        private Repository $config,
    ) {}

    /**
     * @param  list<int>  $userIds
     */
    public function store(PlannedNotification $plan, array $userIds): void
    {
        if ($userIds === []) {
            return;
        }

        $data = json_encode($this->messages->payload($plan->message), JSON_THROW_ON_ERROR);
        $notifiable = $this->notifiableType();
        $now = $this->clock->now();
        $rows = [];

        foreach ($userIds as $userId) {
            $rows[] = [
                'id' => self::idFor($plan->deliveryKey, $userId),
                'type' => $plan->message->type->value,
                'notifiable_type' => $notifiable,
                'notifiable_id' => $userId,
                'data' => $data,
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            DatabaseNotification::query()->insertOrIgnore($chunk);
        }
    }

    public static function idFor(string $deliveryKey, int $userId): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, $deliveryKey.':'.$userId)->toString();
    }

    private function notifiableType(): string
    {
        $model = $this->config->get('auth.providers.users.model');

        if (! is_string($model) || ! is_subclass_of($model, Model::class)) {
            throw MissingNotifiableModelException::configured();
        }

        return (string) Relation::getMorphAlias($model);
    }
}
