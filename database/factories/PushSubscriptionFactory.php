<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Notifications\Models\PushSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PushSubscription>
 */
final class PushSubscriptionFactory extends Factory
{
    /**
     * @var class-string<PushSubscription>
     */
    protected $model = PushSubscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/'.Str::random(40);

        return [
            'user_id' => UserFactory::new()->volunteer(),
            'endpoint' => $endpoint,
            'endpoint_hash' => PushSubscription::hashOf($endpoint),
            'p256dh' => Str::random(87),
            'auth' => Str::random(22),
        ];
    }

    public function forUser(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['user_id' => $userId]);
    }

    public function atEndpoint(string $endpoint): static
    {
        return $this->state(fn (array $attributes): array => ['endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashOf($endpoint)]);
    }
}
