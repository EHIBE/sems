<?php

declare(strict_types=1);

namespace App\Features\Notifications\Api\Requests;

use App\Features\Notifications\DTOs\SubscribePushData;

final class SubscribePushRequest extends PushRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:'.self::ENDPOINT_MAX_LENGTH, 'url:https'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{87}$/'],
            'keys.auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/'],
        ];
    }

    public function toData(): SubscribePushData
    {
        return new SubscribePushData(
            endpoint: $this->string('endpoint')->toString(),
            p256dh: $this->string('keys.p256dh')->toString(),
            auth: $this->string('keys.auth')->toString(),
        );
    }
}
