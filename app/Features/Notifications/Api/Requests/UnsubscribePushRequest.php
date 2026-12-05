<?php

declare(strict_types=1);

namespace App\Features\Notifications\Api\Requests;

use App\Features\Notifications\DTOs\UnsubscribePushData;

final class UnsubscribePushRequest extends PushRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:'.self::ENDPOINT_MAX_LENGTH],
        ];
    }

    public function toData(): UnsubscribePushData
    {
        return new UnsubscribePushData($this->string('endpoint')->toString());
    }
}
