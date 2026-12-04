<?php

declare(strict_types=1);

namespace App\Features\Notifications\Api\Resources;

use App\Features\Notifications\DTOs\PushSubscriptionData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PushSubscriptionResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly PushSubscriptionData $subscription)
    {
        parent::__construct($subscription);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['id' => $this->subscription->id];
    }
}
